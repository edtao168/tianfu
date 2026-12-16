<?php // app/Livewire/Finance/AccountIndex.php

namespace App\Livewire\Finance;

use Carbon\Carbon;
use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\Attributes\Computed;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use App\Models\Currency;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use App\Models\Shop;
use App\Services\CurrencyService;
use App\Services\MoneyCalculator;
use App\Traits\WithAlert;

class AccountIndex extends Component
{
    use WithAlert;

    // ============================================================
    // 表單屬性
    // ============================================================
    public $showAccountModal = false;
    public $editingAccountId = null;
    public $accountName = '';
    public $accountType = 'cash';
    public $accountCurrency = 'TWD';
    public $accountBalance = 0;
    public $accountMemo = '';
    public $currentShopId;
    public $autoRefresh = true;
    
    // 統計資料
    public $periodStats = [];
    
    // ============================================================
    // 初始化
    // ============================================================
    public function mount()
    {
        // 取當前帳本：優先 session，其次當前 user 所屬的第一個 shop，最後 fallback 1。
		// 註：不可用 Shop::first()，因為那是「資料庫中第一個 shop」，
		//     多帳本時可能不是當前 user 所屬的 shop。
		$this->currentShopId = session('current_shop_id')
			?? auth()->user()?->shops()->value('shops.id')
			?? 1;
        $this->loadPeriodStats();
		
		// 檢查是否有背景自動生成的定期收支通知
		$this->checkPendingRecurringNotices();
    }
	
	/**
	 * 檢查目前使用者是否為目前商店的擁有者
	 */
	private function isOwner(): bool
	{
		return Shop::where('id', $this->currentShopId)
			->whereHas('users', function ($q) {
				$q->where('users.id', auth()->id())
				  ->where('shop_user.role', 'owner');
			})
			->exists();
	}

    public function checkPendingRecurringNotices()
    {
        $cacheKey = 'pending_recurring_notice_' . $this->currentShopId;
        
        // P1-9：單次 pull 取代 has + pull，避免競態下取得 null 導致 implode(null) TypeError。
        // pull 會「讀取後立刻清除」，語意與原本一致；!empty 同時擋 null 與空陣列。
        $titles = cache()->pull($cacheKey);

        if (!empty($titles)) {
            $listText = implode('<br>', $titles);

            // 呼叫 WithAlert 中的強制確認視窗 (allowOutsideClick => false)
            $this->showWarningAlert(
                '系統已自動生成以下定期收支',
                '<div class="text-left mt-2 space-y-1">' . $listText . '</div>'
            );
        }
    }
    
    // ============================================================
    // 計算屬性
    // ============================================================
    
    #[Computed]
	public function shops()
	{
		// 只取當前 user 所屬的 shop，避免看到不屬於自己的帳本
		return auth()->user()?->shops()->get() ?? collect();
	}
    
	#[Computed]
	public function currencyGroups()
	{
		$currencyService = app(CurrencyService::class);
		$groups = [];

		$currencies = Currency::where('is_active', true)
			->where('shop_id', $this->currentShopId)
			->orderByRaw('is_base DESC')
			->orderBy('code')
			->get();

		foreach ($currencies as $currency) {
			// 帳本隔離：只依 shop_id（帳本）過濾，不再用 user_id。
			// 同帳本下其他成員建立的帳戶也會出現（符合「帳本隔離」語意）。
			// 顯式 where('shop_id', ...) 與 FinancialAccount 的 HasShop global scope
			// 單帳本下等價；多帳本啟用時可移除以避免條件疊加。
			$accounts = FinancialAccount::where('shop_id', $this->currentShopId)
				->where('currency', $currency->code)
				->where('is_active', true)
                ->get()
                ->map(function ($account) {
                    $account->calculated_balance = (float) $account->calculated_balance;
                    return $account;
                });

			if ($accounts->isNotEmpty()) {
				$groups[] = [
					'currency' => $currency->code,
					'currency_name' => $currency->name,
					'currency_symbol' => $currency->symbol,
					'total_balance' => $accounts->sum('calculated_balance'),
					'accounts' => $accounts,
					'theme' => $currencyService->getThemeColor($currency->code),
				];
			}
		}

		return $groups;
	}
    
	#[Computed]
	public function totalAssets()
	{
		$currencyService = app(CurrencyService::class);
		$baseCurrency = $currencyService->getBaseCurrency();

		if (!$baseCurrency) {
			return [
				'total' => 0,
				'total_raw' => '0.0000',   // P1-1：原始 string，供 comparison 使用
				'base_symbol' => '$',
				'base_code' => 'N/A',
				'breakdown' => [],
				'has_assets' => false,
			];
		}

		$total = '0.0000';
		$breakdown = [];

		foreach ($this->currencyGroups as $group) {
			$currency = $currencyService->findByCode($group['currency']);
			if (!$currency) {
				continue;
			}

			$balance = (string) $group['total_balance'];

			if (bccomp($balance, '0.0000', 4) === 0 && !$currency->is_base) {
				continue;
			}

			$convertedValue = $currency->is_base
				? $balance
				: $currencyService->convertToBase($balance, $currency->code);

			$total = MoneyCalculator::add($total, $convertedValue, 4);

			$breakdown[] = [
				'code' => $currency->code,
				'name' => $currency->name,
				'symbol' => $currency->symbol,
				'balance' => (float) $balance,
				'rate' => $currency->rate,
				'converted' => (float) $convertedValue,
				'is_base' => $currency->is_base,
				'theme' => config('business.currency_theme_map.' . $currency->code, 'blue'),
			];
		}

		usort($breakdown, fn($a, $b) => $b['balance'] <=> $a['balance']);

		return [
			'total' => (float) $total,   // 對外契約維持 float（Blade 顯示用）
			'total_raw' => $total,       // P1-1：原始 string（4 位小數），供 comparison 精確運算
			'base_symbol' => $baseCurrency->symbol,
			'base_code' => $baseCurrency->code,
			'breakdown' => $breakdown,
			'has_assets' => bccomp($total, '0.0000', 4) > 0,
		];
	}

	/**
	 * 去年年終（12/31 23:59:59）總資產，基準幣別口徑。
	 *
	 * 回傳 null 代表「無可比資料」，Blade 端整列比較列不渲染。
	 *
	 * 判斷「無可比資料」的規則（層次一）：
	 *   去年 12/31 之前，該帳本完全沒有任何交易紀錄 → 視為新用戶 → null。
	 *
	 * 口徑：
	 *   - 各帳戶以 FinancialAccount::getBalanceAtDate(去年年底) 取得該時點餘額，
	 *     完全重用既有正負號規則，不在此重寫。
	 *   - 匯率採「現行 rate」換算（與 totalAssets 同口徑），
	 *     不混入歷史匯率，避免口徑不一致。
	 *   - 全程 MoneyCalculator。
	 *   - 帳本隔離：只依 shop_id 過濾，不再用 user_id（同帳本下其他成員的帳戶與交易也會納入）。
	 */
	#[Computed]
	public function lastYearEndTotalAssets(): ?array
	{
		$currencyService = app(CurrencyService::class);
		$baseCurrency = $currencyService->getBaseCurrency();

		if (! $baseCurrency) {
			return null;
		}

		$lastYearEnd = Carbon::now()->subYear()->endOfYear(); // 去年 12/31 23:59:59

		// 層次一：去年年底前該帳本有無任何交易？沒有 → 新用戶，無可比資料
		// 帳本隔離：只依 shop_id 過濾，不再用 user_id。
		$hasAnyTransaction = Transaction::where('shop_id', $this->currentShopId)
			->where('recorded_at', '<=', $lastYearEnd)
			->exists();

		if (! $hasAnyTransaction) {
			return null;
		}

		// 去年年底前已存在之帳戶（不過濾 is_active，避免漏算已停用帳戶；
		// 以 created_at 判斷該帳戶當時是否存在，精準排除「今年才建」的帳戶）
		// 帳本隔離：只依 shop_id 過濾，不再用 user_id。
		$accounts = FinancialAccount::where('shop_id', $this->currentShopId)
			->where('created_at', '<=', $lastYearEnd)
			->get();

		if ($accounts->isEmpty()) {
			return null;
		}

		$total = '0.0000';

		foreach ($accounts as $account) {
			$currency = $currencyService->findByCode($account->currency);
			if (! $currency) {
				continue;
			}

			// 重用既有方法，取得該時點餘額（string，4 位小數）
			$balanceAtLastYearEnd = $account->getBalanceAtDate($lastYearEnd);

			$converted = $currency->is_base
				? $balanceAtLastYearEnd
				: $currencyService->convertToBase($balanceAtLastYearEnd, $currency->code);

			$total = MoneyCalculator::add($total, $converted, 4);
		}

		return [
			'total'       => $total,                    // string
			'base_symbol' => $baseCurrency->symbol,
			'base_code'   => $baseCurrency->code,
		];
	}

	/**
	 * 較去年比結果。null → Blade 整列隱藏。
	 * 差值、百分比、方向皆在後端算好，Blade 不重算。
	 */
	#[Computed]
	public function totalAssetsComparison(): ?array
	{
		$lastYear = $this->lastYearEndTotalAssets;

		if ($lastYear === null) {
			return null;
		}

		$currencyService = app(CurrencyService::class);
		$baseCurrency    = $currencyService->getBaseCurrency();

		if (! $baseCurrency) {
			return null;
		}

		// P1-1：改取 total_raw（原始 string），避免 float → string 精度折返。
		// total_raw 由 totalAssets 以 MoneyCalculator 累加得出，與 lastYear['total'] 同為 4 位小數字串。
		$current  = $this->totalAssets['total_raw'];
		$previous = $lastYear['total'];

		$diff = MoneyCalculator::sub($current, $previous, 4);
		$cmp  = MoneyCalculator::compare($diff, '0.0000', 4);

		$isFlat = $cmp === 0;
		$isUp   = $cmp > 0;

		// 百分比：去年年終 > 0 才計算，否則 null（只顯示絕對值）
		$pct = null;
		if (MoneyCalculator::compare($previous, '0.0000', 4) > 0) {
			$ratio = MoneyCalculator::div($diff, $previous, 6); // 差值 / 去年
			$pct   = MoneyCalculator::mul($ratio, '100', 2);    // 轉 %
		}

		// 顯示用絕對值差（保留正負由箭頭與文字表達）
		$absDiff = MoneyCalculator::compare($diff, '0.0000', 4) < 0
			? MoneyCalculator::sub('0', $diff, 4)
			: $diff;

		return [
			'is_up'       => $isUp,
			'is_flat'     => $isFlat,
			'diff'        => $diff,                                         // string
			'abs_diff'    => $absDiff,                                      // string
			'display_diff'=> $currencyService->format($absDiff, $baseCurrency),
			'pct'         => $pct !== null ? (float) $pct : null,           // float 僅供顯示
			'base_symbol' => $baseCurrency->symbol,
			'base_code'   => $baseCurrency->code,
		];
	}
    
    // ============================================================
    // 期間統計
    // ============================================================
    
    public function loadPeriodStats()
	{
		$currencyService = app(CurrencyService::class);
		$baseCurrency = $currencyService->getBaseCurrency();

		if (!$baseCurrency) {
			$this->periodStats = [];
			return;
		}

		foreach (['today', 'month', 'year'] as $period) {
			$this->periodStats[$period] = $this->calculatePeriodStats($period, $baseCurrency);
		}
	}
    
    private function calculatePeriodStats($period, $baseCurrency)
	{
		$currencyService = app(CurrencyService::class);
		$baseCode = $baseCurrency->code;

		// P3-3（可選微優化）：迴圈外先取一次幣別集合（cache 命中時純記憶體），
		// 迴圈內改用 map 查找，省下每筆交易一次 cache 檢查。
		// 注意：getAllCurrencies 回傳 keyBy('code') 的 Collection，可直接以 code 索引。
		$currencyMap = $currencyService->getAllCurrencies();

		$now = now();
		$startDate = match ($period) {
			'today' => $now->copy()->startOfDay(),
			'month' => $now->copy()->startOfMonth(),
			'year'  => $now->copy()->startOfYear(),
			default => $now->copy()->startOfDay(),
		};

		// 帳本隔離：只依 shop_id（帳本）過濾，不再用 user_id。
		// 同帳本下所有成員的交易都會納入（符合「帳本隔離」語意）。
		// 顯式 where('shop_id', ...) 與 Transaction 的 HasShop global scope
		// 單帳本下等價；多帳本啟用時可移除以避免條件疊加。
		$transactions = Transaction::where('shop_id', $this->currentShopId)
			->where('recorded_at', '>=', $startDate)
			->where('recorded_at', '<=', $now)
			->with(['fromAccount:id,currency', 'toAccount:id,currency'])
			->get();

		$income = '0.0000';
		$expense = '0.0000';
		$details = [];

		foreach ($transactions as $transaction) {
			$currencyCode = $transaction->currency
				?? $transaction->fromAccount?->currency
				?? $transaction->toAccount?->currency
				?? $baseCode;

			// P3-3：改用預取的 map，不再每筆呼叫 getCurrency（避免重複 cache 檢查）。
			$currency = $currencyMap[$currencyCode] ?? null;

			if (!$currency) {
				continue;
			}

			$amountRaw = (string) $transaction->amount;

			$amountInBase = $currency->is_base
				? $amountRaw
				: $currencyService->convertToBase($amountRaw, $currencyCode);

			if ($transaction->type === 'income') {
				$income = MoneyCalculator::add($income, $amountInBase, 4);
			} elseif ($transaction->type === 'expense') {
				$expense = MoneyCalculator::add($expense, $amountInBase, 4);
			}

			if (!isset($details[$currencyCode])) {
				$details[$currencyCode] = [
					'code' => $currencyCode,
					'symbol' => $currency->symbol,
					'income' => '0.0000',
					'expense' => '0.0000',
				];
			}

			if ($transaction->type === 'income') {
				$details[$currencyCode]['income'] = MoneyCalculator::add(
					$details[$currencyCode]['income'], $amountRaw, 4
				);
			} elseif ($transaction->type === 'expense') {
				$details[$currencyCode]['expense'] = MoneyCalculator::add(
					$details[$currencyCode]['expense'], $amountRaw, 4
				);
			}
		}

		// --------------------------------------------------------
		// P0-2：差額由後端以 MoneyCalculator 計算，Blade 僅顯示。
		// 注意：此處 $income / $expense 仍是未格式化的原始 string（4 位小數），
		//       必須在 number_format 之前計算，避免格式化字串反解析折返。
		// --------------------------------------------------------
		$profit     = MoneyCalculator::sub($income, $expense, 4);
		$isNegative = MoneyCalculator::compare($profit, '0.0000', 4) < 0;

		return [
			'income'         => number_format((float) $income, 2),
			'expense'        => number_format((float) $expense, 2),
			'profit'         => $profit,                              // string，4 位小數
			'profit_display' => number_format((float) $profit, 2),    // 顯示用格式化字串
			'is_negative'    => $isNegative,                          // bool
			'base_symbol'    => $baseCurrency->symbol,
			'base_code'      => $baseCode,
			// P3-15：details 保留供未來「收支明細彈窗」使用；目前 Blade 僅用 count()。
			//         若確定長期不用，可改為只回傳 'currency_count' => count($details)。
			'details'        => $details,
		];
	}
    
    public function showPeriodDetail($period)
    {
		$dateMode = match($period) {
			'today' => 'day',
			'month' => 'month',
			'year'  => 'year',
			default => 'month',
		};

		$titleMap = [
			'today' => '本日交易明細',
			'month' => '本月交易明細',
			'year'  => '本年度交易明細',
		];

		$this->dispatch('open-transaction-list-modal', params: [
			'dateMode' => $dateMode,
			'title'    => $titleMap[$period] ?? '交易明細',
		]);
	}
    
    // ============================================================
    // 總資產刷新
    // ============================================================

	#[On('refresh-data')]
    public function refreshData()
    {
        // P2-4：顯式失效四個 Computed，避免依賴隱式鏈式失效。
        // totalAssetsComparison 依賴 totalAssets 與 lastYearEndTotalAssets；
        // lastYearEndTotalAssets 依賴 DB 狀態。四者一併失效，意圖明確。
        unset($this->currencyGroups);
        unset($this->totalAssets);
        unset($this->lastYearEndTotalAssets);
        unset($this->totalAssetsComparison);
        $this->loadPeriodStats();
    }
    
    // ============================================================
    // 帳戶 CRUD
    // ============================================================
    
    public function openCreateModal()
    {
        if (!$this->isOwner()) {
			$this->dispatch('notify', message: '權限不足：只有帳本擁有者可以新增帳戶', type: 'error');
			return;
		}
		$this->resetForm();
        $this->showAccountModal = true;
    }
    
    #[On('edit-account-from-transactions')]
    public function editAccount($accountId = null)
    {
		if (!$this->isOwner()) {
			$this->dispatch('notify', message: '權限不足：只有帳本擁有者可以編輯帳戶', type: 'error');
			return;
		}
		if (!$accountId) {
            return;
        }

        $account = FinancialAccount::findOrFail($accountId);
		$this->editingAccountId = $accountId;
		$this->accountName = $account->name;
		$this->accountType = $account->type;
		$this->accountCurrency = $account->currency;
		$this->accountBalance = $account->balance;
		$this->accountMemo = $account->memo ?? '';
        $this->showAccountModal = true;
    }
    
    public function saveAccount()
    {
        if (!$this->isOwner()) {
			$this->dispatch('notify', message: '權限不足：只有帳本擁有者可以儲存帳戶', type: 'error');
			return;
		}
		// 以 Rule::exists 帶 shop_id 限制，合併驗證與查詢，錯誤訊息更精準。
        // 註：shop_id 實為 ledger_id（帳本）。
        $this->validate([
            'accountName' => 'required|string|max:255',
            'accountType' => 'required|string|in:cash,bank,e-wallet,securities',
            'accountCurrency' => [
                'required',
                'string',
                Rule::exists('currencies', 'code')->where('shop_id', $this->currentShopId),
            ],
            'accountBalance' => 'required|numeric|min:0',
            'accountMemo' => 'nullable|string|max:500',
        ]);
        
        $currency = Currency::where('code', $this->accountCurrency)
            ->where('shop_id', $this->currentShopId)
            ->firstOrFail();
        
        if ($this->editingAccountId) {
            $account = FinancialAccount::findOrFail($this->editingAccountId);
            $account->update([
                'name' => $this->accountName,
                'type' => $this->accountType,
                'currency' => $currency->code,
                'balance' => $this->accountBalance,
                'memo' => $this->accountMemo,
                // ----------------------------------------------------
                // P1-5：shop_id 實為 ledger_id（帳本）。
                // 目前保留「編輯時同步至當前帳本」之行為。
                // 若你的設計是「編輯帳戶不應搬移帳本」，請移除下一行。
                // 若刻意同步（例如帳本切換後編輯即歸屬新帳本），則保留。
                // ----------------------------------------------------
                'shop_id' => $this->currentShopId,
            ]);
            $message = '帳戶已更新！';
        } else {
            FinancialAccount::create([
                'name' => $this->accountName,
                'type' => $this->accountType,
                'currency' => $currency->code,
                'balance' => $this->accountBalance,
                'memo' => $this->accountMemo,
                'shop_id' => $this->currentShopId,
                'user_id' => auth()->id(),   // 建立者記錄，不用於查詢隔離
                'is_active' => true,
            ]);
            $message = '帳戶已新增！';
        }
        
        $this->showAccountModal = false;
        $this->resetForm();
        $this->refreshData();
        $this->dispatch('notify', message: $message);
    }
    
    public function deleteAccount($id)
    {
        if (!$this->isOwner()) {
			$this->dispatch('notify', message: '權限不足：只有帳本擁有者可以刪除帳戶', type: 'error');
			return;
		}
	
		$account = FinancialAccount::findOrFail($id);
        
        // 以 closure 包住兩個 orWhere 條件，避免 global scope 的 where('shop_id', ...)
		// 因 OR 優先序而只約束其中一支。
		// 原寫法實際 SQL 為：(shop_id = <當前> AND from_account_id = ?) OR to_account_id = ?
		// → to_account_id 分支不受 shop 限制，多帳本下會誤判。
        $hasTransactions = Transaction::where(function ($q) use ($id) {
                $q->where('from_account_id', $id)
                  ->orWhere('to_account_id', $id);
            })
            ->exists();
        
        if ($hasTransactions) {
            $this->dispatch('notify', message: '此帳戶已有交易記錄，無法刪除！');
            return;
        }
        
        $account->delete();
        $this->refreshData();
        $this->dispatch('notify', message: '帳戶已刪除！');
    }
    
    private function resetForm()
    {
        $this->editingAccountId = null;
        $this->accountName = '';
        $this->accountType = 'cash';
        $this->accountCurrency = 'TWD';
        $this->accountBalance = 0;
        $this->accountMemo = '';
    }
    
    // ============================================================
    // 其他功能
    // ============================================================
    
    public function viewAccountTransactions($accountId)
    {
		$account = FinancialAccount::find($accountId);

		$this->dispatch('open-transaction-list-modal', params: [
			'accountId' => $accountId,
			'dateMode'  => 'month',
			'title'     => ($account ? $account->name . ' - ' : '') . '交易明細',
		]);
	}
    
    public function switchShop($shopId)
	{
		// 檢查 user 是否屬於該 shop
		if (!auth()->user()?->shops()->where('shops.id', $shopId)->exists()) {
			$this->dispatch('notify', message: '您不屬於該帳本', type: 'error');
			return;
		}

		$this->currentShopId = $shopId;
		session(['current_shop_id' => $shopId]);
		$this->refreshData();
	}
    
    // ============================================================
    // 渲染
    // ============================================================
    
    /**
     * P3-8：availableCurrencies 改為 Computed，避免每次 render 都查 DB。
     * 依賴 currentShopId；switchShop 時由 refreshData() 一併失效（見下方 unset）。
     */
    #[Computed]
    public function availableCurrencies(): array
    {
        return Currency::where('shop_id', $this->currentShopId)
            ->where('is_active', true)
            ->pluck('name', 'code')
            ->toArray();
    }

    /**
     * P3-16：提供基準幣別符號給 Blade，消除 Blade 內硬編碼 'NT$'。
     */
    #[Computed]
    public function baseCurrencySymbol(): string
    {
        return app(CurrencyService::class)->getBaseCurrencySymbol();
    }

    public function render()
	{
		$accountTypeOptions = collect(config('business.account_types', []))
			->map(fn ($item, $key) => ['id' => $key, 'name' => $item['name']])
			->values()
			->all();

		return view('livewire.finance.account-index', [
			'accountTypeOptions'  => $accountTypeOptions,
			'availableCurrencies' => $this->availableCurrencies,
			'baseCurrencySymbol'  => $this->baseCurrencySymbol,
			'isOwner'             => $this->isOwner(),
		])->layout('layouts.app');
	}
}