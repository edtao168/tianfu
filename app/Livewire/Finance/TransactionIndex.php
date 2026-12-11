<?php // app/Livewire/Finance/TransactionIndex.php

namespace App\Livewire\Finance;

use App\Models\Category;
use App\Models\Currency;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Services\CurrencyService;
use App\Services\MoneyCalculator;
use App\Traits\WithDateNavigation;
use Carbon\Carbon;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class TransactionIndex extends Component
{
    use WithPagination, WithDateNavigation;

    // UI 開關與篩選屬性
    public bool $showFilters = false;
    public ?string $searchCurrency = null;
    public ?int $searchAccountId = null;
    public ?int $searchCategoryId = null;
    public ?string $searchType = null;
    public string $search = '';

    public function mount()
    {
        // 預設月模式；gotoCurrentDate 依 dateMode 產生對應格式
        $this->dateMode = 'month';
        $this->gotoCurrentDate();
    }

    #[On('refresh-data')]
    public function refreshData()
    {
        $this->resetPage();
    }

    protected function onDateChanged()
    {
        $this->resetPage();
    }

    /**
     * 切換時間粒度（day | month | year）
     * 切換時保留「當前時間點」的語意，例如：
     *   月 2026-11 → 年 2026 → 日 2026-11-13（取今天）
     */
    public function updatedDateMode($value)
    {
        if (!in_array($value, ['day', 'month', 'year'], true)) {
            $this->dateMode = 'month';
            $value = 'month';
        }

        $parsed = $this->parseCurrentDate();

        $this->currentDate = match ($value) {
            'year'  => $parsed->format('Y'),
            'day'   => $parsed->format('Y-m-d'),
            default => $parsed->format('Y-m'),
        };

        $this->resetPage();
    }

    public function getBaseCurrencyProperty()
    {
        return Currency::where('is_base', true)->first();
    }

    /**
     * 清除所有篩選條件（篩選面板四項 + 關鍵字搜尋）
     */
    public function clearAllFilters(): void
    {
        $this->searchCurrency   = null;
        $this->searchAccountId  = null;
        $this->searchCategoryId = null;
        $this->searchType       = null;
        $this->search           = '';
        $this->resetPage();
    }

    /**
     * 將聚合結果（每筆含 code 幣別、total 金額）逐筆轉為基準幣並累加。
     *
     * @param  \Illuminate\Support\Collection  $agg              聚合結果（含 code / total）
     * @param  CurrencyService                 $service        幣別服務
     * @param  bool                            $needsConversion 是否需轉幣（選帳戶時為 false）
     * @return string 累加後的基準幣總額（4 位精度字串）
     */
    private function sumAggregatedToBase($agg, CurrencyService $service, bool $needsConversion): string
    {
        $total = '0.0000';

        foreach ($agg as $row) {
            $amount = (string) $row->total;

            if ($needsConversion) {
                $currency = $service->getCurrency($row->code);
                if (!$currency) {
                    continue;
                }
                $amountInBase = $currency->is_base
                    ? $amount
                    : $service->convertToBase($amount, $row->code);
            } else {
                $amountInBase = $amount;
            }

            $total = MoneyCalculator::add($total, $amountInBase, 4);
        }

        return $total;
    }

    /**
     * 渲染組件視圖
     */
    public function render()
    {
        $parsedDate = $this->parseCurrentDate();

        // ---------- 日期顯示與狀態判斷（三態） ----------
        $dateDisplay = match ($this->dateMode) {
            'day'   => $parsedDate->format('Y 年 m 月 d 日'),
            'year'  => $parsedDate->format('Y 年'),
            default => $parsedDate->format('Y 年 m 月'),
        };

        $isCurrent = match ($this->dateMode) {
            'day'   => $parsedDate->isToday(),
            'year'  => $parsedDate->isCurrentYear(),
            default => $parsedDate->isCurrentMonth(),
        };

        // ---------- 期間區間（三態） ----------
        [$start, $end] = match ($this->dateMode) {
            'day'   => [$parsedDate->copy()->startOfDay(),   $parsedDate->copy()->endOfDay()],
            'year'  => [$parsedDate->copy()->startOfYear(),  $parsedDate->copy()->endOfYear()],
            default => [$parsedDate->copy()->startOfMonth(), $parsedDate->copy()->endOfMonth()],
        };

        $query = Transaction::query()
            ->whereBetween('recorded_at', [$start, $end])
            ->with(['category', 'fromAccount', 'toAccount']);

        // ---------- 條件篩選 ----------
        if ($this->searchCategoryId) {
            // 選父類別時，連同其子類別的交易一併查出（分類僅兩層）
            // 一次查詢取得子類 id；子類（無子）時 childIds 為空，僅查自身
            $childIds = Category::where('parent_id', $this->searchCategoryId)
                ->pluck('id')
                ->all();

            $categoryIds = empty($childIds)
                ? [$this->searchCategoryId]
                : array_values(array_unique([...$childIds, $this->searchCategoryId]));

            $query->whereIn('category_id', $categoryIds);
        }

        if ($this->searchAccountId) {
            $query->where(function ($q) {
                $q->where('from_account_id', $this->searchAccountId)
                  ->orWhere('to_account_id', $this->searchAccountId);
            });
        }

        if ($this->searchType) {
            $query->where('type', $this->searchType);
        }

        if ($this->searchCurrency) {
            $query->where(function ($q) {
                $q->whereHas('fromAccount', fn($a) => $a->where('currency', $this->searchCurrency))
                  ->orWhereHas('toAccount', fn($a) => $a->where('currency', $this->searchCurrency));
            });
        }

        // 關鍵字搜索：同時支援 備註 (memo) 與 類別名稱 (category->name)
        if (!empty($this->search)) {
            $searchTerm = '%' . $this->search . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('memo', 'like', $searchTerm)
                  ->orWhereHas('category', function ($catQuery) use ($searchTerm) {
                      $catQuery->where('name', 'like', $searchTerm);
                  });
            });
        }

        // ---------- 期間交易明細（列表明細，保留完整載入） ----------
        $periodTransactions = (clone $query)->orderBy('recorded_at', 'desc')->get();

        // ---------- 收支彙總（SQL 聚合，降為幣別數） ----------
        // 幣別與匯率已由 CurrencyService 內部快取
        $currencyService = app(CurrencyService::class);

        $needsConversion = !$this->searchAccountId; // 選帳戶：不轉幣，用原幣

        // 子查詢取幣別時，補上帳本隔離（與 HasShop 同源，不寫死）
        $currentShopId = (int) (session('current_shop_id') ?? 1);

        // 收入：依 toAccount 幣別聚合（子查詢取幣別，避免 join 的欄位 ambiguous）
        $incomeAgg = (clone $query)
            ->where('transactions.type', 'income')
            ->selectRaw('
                (SELECT currency FROM financial_accounts WHERE id = transactions.to_account_id AND shop_id = ?) as code,
                SUM(transactions.amount) as total
            ', [$currentShopId])
            ->groupBy('code')
            ->get();

        // 支出：依 fromAccount 幣別聚合（子查詢取幣別）
        $expenseAgg = (clone $query)
            ->where('transactions.type', 'expense')
            ->selectRaw('
                (SELECT currency FROM financial_accounts WHERE id = transactions.from_account_id AND shop_id = ?) as code,
                SUM(transactions.amount) as total
            ', [$currentShopId])
            ->groupBy('code')
            ->get();

        $totalIncome  = $this->sumAggregatedToBase($incomeAgg,  $currencyService, $needsConversion);
        $totalExpense = $this->sumAggregatedToBase($expenseAgg, $currencyService, $needsConversion);

        // ---------- 分組策略（依模式不同） ----------
        // year  : 按「月」分組（Y-m），避免 365 個日期群組
        // day/month : 按「日」分組（Y-m-d）
        $groupFormat = $this->dateMode === 'year' ? 'Y-m' : 'Y-m-d';
        $groupedTransactions = $periodTransactions->groupBy(function ($item) use ($groupFormat) {
            return Carbon::parse($item->recorded_at)->format($groupFormat);
        });

        // ---------- 基礎選單與貨幣資料 ----------
        $categories = Category::all();
        $accounts   = FinancialAccount::where('is_active', true)->get();

        // 幣別走 CurrencyService 快取（僅 is_active；若下拉需含停用幣別，請改回 Currency::all()）
        $currencies = [];
        foreach ($currencyService->getAllCurrencies() as $code => $c) {
            $currencies[$code] = [
                'name'   => $c->name,
                'symbol' => $c->symbol,
            ];
        }

        return view('livewire.finance.transaction-index', [
            'groupedTransactions' => $groupedTransactions,
            'transactionCount'    => $periodTransactions->count(),
            'categories'          => $categories,
            'accounts'            => $accounts,
            'currencies'          => $currencies,

            // 三態顯示
            'dateDisplay'         => $dateDisplay,
            'isCurrent'           => $isCurrent,
            'dateMode'            => $this->dateMode,
            'groupFormat'         => $groupFormat,

            'totalIncome'         => number_format((float) $totalIncome, 2),
            'totalExpense'        => number_format((float) $totalExpense, 2),
            'baseSymbol'          => $this->baseCurrency?->symbol ?? 'NT$',
        ])->layout('components.layouts.app');
    }
}