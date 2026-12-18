<?php
// app/Livewire/Finance/CurrencyIndex.php

namespace App\Livewire\Finance;

use App\Models\Currency;
use App\Models\Shop;
use Livewire\Component;
use Livewire\WithPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class CurrencyIndex extends Component
{
    use WithPagination;

    // 表單屬性
    public $showForm = false;
    public $editingId = null;

    public $code = '';
    public $name = '';
    public $symbol = '';
    public $rate = '';
    public $is_base = false;
    public $is_active = true;

    // 當前選中的 Shop（帳本）
    public $currentShopId = null;

    // 搜尋和篩選
    public $search = '';
    public $filterActive = 'all'; // all, active, inactive

    // 註：唯一性規則改於 save() 內以 Rule::unique 動態組裝（依 currentShopId 隔離），
    //     不再使用 class 屬性 $rules（原 {shop_id} 佔位符未被替換，create 分支會失效）。

    protected $messages = [
        'code.required' => '請輸入幣別代碼',
        'code.size' => '幣別代碼必須為 3 個字元',
        'code.unique' => '此幣別代碼已存在',
        'name.required' => '請輸入幣別名稱',
        'symbol.required' => '請輸入幣別符號',
        'rate.required' => '請輸入匯率',
        'rate.min' => '匯率必須大於 0',
        'rate.numeric' => '匯率必須為數字',
    ];

    public function mount()
    {
        // 帳本解析：讀 session → fallback 使用者第一個 shop → fallback 1。
        // 註：不在此回寫 session（EnsureUserBelongsToShop / Login / Register 已負責寫入），
        //     避免多帳本切換 UI 未啟用前引入額外 session 依賴（規範第三節第 7 條）。
        $this->currentShopId = session('current_shop_id')
            ?? Auth::user()?->shops()->value('shops.id')
            ?? 1;
    }

    /**
     * 檢查目前登入者是否為目前租戶的 owner。
     * 權威來源：shop_user.role = 'owner'（規範第三節第 4 條）。
     * 維持 whereHas 寫法（已驗證可用，不引入 ownerViaPivot / wherePivot 的 500 風險）。
     */
    private function isOwner(): bool
    {
        return Shop::where('id', $this->currentShopId)
            ->whereHas('users', function ($q) {
                $q->where('users.id', Auth::id())
                  ->where('shop_user.role', 'owner');
            })
            ->exists();
    }

    protected function getCurrencies()
    {
        $query = Currency::where('shop_id', $this->currentShopId);

        // 搜尋
        if (!empty($this->search)) {
            $query->where(function ($q) {
                $q->where('code', 'like', '%' . $this->search . '%')
                  ->orWhere('name', 'like', '%' . $this->search . '%');
            });
        }

        // 篩選
        if ($this->filterActive === 'active') {
            $query->where('is_active', true);
        } elseif ($this->filterActive === 'inactive') {
            $query->where('is_active', false);
        }

        return $query->orderBy('is_base', 'desc')
                     ->orderBy('code')
                     ->paginate(10);
    }

    protected function getBaseCurrency()
    {
        return Currency::where('shop_id', $this->currentShopId)
                       ->where('is_base', true)
                       ->first();
    }

    // 取得非本幣的幣別（用於卡片顯示）
    protected function getForeignCurrencies()
    {
        return Currency::where('shop_id', $this->currentShopId)
                       ->where('is_base', false)
                       ->get();
    }

    // ============================================================
    // CRUD 操作
    // ============================================================

    public function create()
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以新增幣別');
            return;
        }
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit($id)
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以編輯幣別');
            return;
        }
        $currency = Currency::where('shop_id', $this->currentShopId)->findOrFail($id);

        $this->editingId = $id;
        $this->code = $currency->code;
        $this->name = $currency->name;
        $this->symbol = $currency->symbol;
        $this->rate = (string) $currency->rate;
        $this->is_base = $currency->is_base;
        $this->is_active = $currency->is_active;
        $this->showForm = true;
    }

    public function save()
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以儲存幣別');
            return;
        }

        // 完全動態組規則：唯一性以 currentShopId 隔離，edit 時 ignore 自身。
        $this->validate([
            'code' => [
                'required', 'string', 'size:3', 'alpha',
                Rule::unique('currencies', 'code')
                    ->where('shop_id', $this->currentShopId)
                    ->ignore($this->editingId),
            ],
            'name' => 'required|string|max:50',
            'symbol' => 'required|string|max:10',
            'rate' => 'required|numeric|min:0.000001|max:999999.999999',
            'is_base' => 'boolean',
            'is_active' => 'boolean',
        ]);

        try {
            $data = [
                'shop_id' => $this->currentShopId,
                'code' => strtoupper($this->code),
                'name' => $this->name,
                'symbol' => $this->symbol,
                'rate' => $this->rate,
                'is_base' => $this->is_base,
                'is_active' => $this->is_active,
            ];

            // 如果要設為本幣，先把其他幣別取消本幣
            if ($this->is_base) {
                Currency::where('shop_id', $this->currentShopId)
                        ->update(['is_base' => false]);
            }

            if ($this->editingId) {
                // 更新
                $currency = Currency::where('shop_id', $this->currentShopId)->findOrFail($this->editingId);
                $currency->update($data);
                session()->flash('message', '幣別已更新！');
            } else {
                // 新增
                Currency::create($data);
                session()->flash('message', '幣別已新增！');
            }

            $this->resetForm();
            $this->showForm = false;

        } catch (\Exception $e) {
            Log::error('儲存幣別失敗', [
                'shop_id' => $this->currentShopId,
                'editing_id' => $this->editingId,
                'exception' => $e,
            ]);
            session()->flash('error', '❌ 操作失敗，請稍後再試或聯絡管理員');
        }
    }

    public function toggleActive($id)
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以停用或啟用幣別');
            return;
        }

        try {
            $currency = Currency::where('shop_id', $this->currentShopId)->findOrFail($id);

            // 本幣不能停用
            if ($currency->is_base && $currency->is_active) {
                session()->flash('error', '❌ 本幣無法停用！');
                return;
            }

            $currency->is_active = !$currency->is_active;
            $currency->save();

            session()->flash('message', '✅ 幣別狀態已更新！');

        } catch (\Exception $e) {
            Log::error('切換幣別狀態失敗', [
                'shop_id' => $this->currentShopId,
                'currency_id' => $id,
                'exception' => $e,
            ]);
            session()->flash('error', '❌ 操作失敗，請稍後再試或聯絡管理員');
        }
    }

	// 註（多帳本待辦）：CurrencyService 目前於建構時讀 session('current_shop_id')，
	// 並於 setShopId 時回寫 session（CurrencyService.php:209，紅線不動）。
	// 若未來 CurrencyService 被 singleton 化，多帳本切換時其 shopId 可能 stale，
	// 需確認生命週期（見 CurrencyService.php:19 註解）。
	// 本頁已移除頁內 switchShop，currentShopId 於 mount 後固定，暫無此問題。
	public function delete($id)
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以刪除幣別');
            return;
        }

        try {
            $currency = Currency::where('shop_id', $this->currentShopId)->findOrFail($id);

            // 檢查是否可刪除
            if ($currency->is_base) {
                session()->flash('error', '❌ 本幣無法刪除！');
                return;
            }

            // 檢查是否被帳戶使用
            // 帳本隔離：FinancialAccount 已套 HasShop global scope（shop_id = 當前帳本），
            // 此處再顯式 where('shop_id', currentShopId) 為防禦性保底：
            // 若 session 與元件 currentShopId 不同步，可避免跨帳本計數誤判。
            // 單帳本下與 global scope 等價（重複條件但正確）。
            $accountCount = $currency->financialAccounts()
                ->where('shop_id', $this->currentShopId)
                ->count();
            if ($accountCount > 0) {
                session()->flash('error', "❌ 有 {$accountCount} 個財務帳戶正在使用此幣別，無法刪除！");
                return;
            }

            $currency->delete();
            session()->flash('message', '✅ 幣別已刪除！');

        } catch (\Exception $e) {
            Log::error('刪除幣別失敗', [
                'shop_id' => $this->currentShopId,
                'currency_id' => $id,
                'exception' => $e,
            ]);
            session()->flash('error', '❌ 操作失敗，請稍後再試或聯絡管理員');
        }
    }

    public function setBase($id)
    {
        if (!$this->isOwner()) {
            session()->flash('error', '❌ 權限不足：只有帳本擁有者可以設定本幣');
            return;
        }

        try {
            $currency = Currency::where('shop_id', $this->currentShopId)->findOrFail($id);

            // 取消所有本幣
            Currency::where('shop_id', $this->currentShopId)
                    ->update(['is_base' => false]);

            // 設定新的本幣
            $currency->update(['is_base' => true, 'rate' => 1.000000]);

            session()->flash('message', '✅ 本幣已更新！');

        } catch (\Exception $e) {
            Log::error('設定本幣失敗', [
                'shop_id' => $this->currentShopId,
                'currency_id' => $id,
                'exception' => $e,
            ]);
            session()->flash('error', '❌ 操作失敗，請稍後再試或聯絡管理員');
        }
    }

    public function cancel()
    {
        $this->resetForm();
        $this->showForm = false;
    }

    public function resetForm()
    {
        $this->reset(['editingId', 'code', 'name', 'symbol', 'rate', 'is_base', 'is_active']);
        $this->resetValidation();
    }

    // 註：switchShop() 已移除（多帳本切換 UI 未啟用前不由此頁切換帳本；
    //     session('current_shop_id') 由 EnsureUserBelongsToShop / Login / Register 負責寫入）。

    public function render()
    {
        $currencies = $this->getCurrencies();
        $baseCurrency = $this->getBaseCurrency();
        $foreignCurrencies = $this->getForeignCurrencies();

        return view('livewire.finance.currency-index', [
            'currencies' => $currencies,
            'baseCurrency' => $baseCurrency,
            'foreignCurrencies' => $foreignCurrencies,
            'isOwner' => $this->isOwner(),
        ])->layout('components.layouts.app');
    }
}