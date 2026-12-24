<?php //app\Livewire\Finance\RecurringIndex.php

namespace App\Livewire\Finance;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\TransactionTemplate;
use App\Models\FinancialAccount;
use App\Models\Category;
use App\Models\Shop;
use App\Traits\WithAlert;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class RecurringIndex extends Component
{
    use WithPagination, WithAlert;

    // 表單屬性
    public bool $showModal = false;
    public bool $showCategoryPicker = false;
    public ?int $editingId = null;
    public string $name = '';
    public string $type = 'expense';
    public ?int $fromAccountId = null;
    public ?int $toAccountId = null;
    public ?int $categoryId = null;
    public string $amount = '';
    public string $cycle_unit = 'yearly';
    public int $interval = 1;
    public string $nextDueDate = '';
    public ?string $endDate = null;
    public string $memo = '';
    public bool $isActive = true;
	public bool $showAccountPicker = false;
    public ?string $accountPickerTarget = null; // 'from' | 'to'

    protected $rules = [
        'name' => 'required|string|max:50',
        'type' => 'required|in:expense,income,transfer',
        'fromAccountId' => 'required|exists:financial_accounts,id',
        'amount' => 'required|numeric|gt:0',
        'cycle_unit' => 'required|in:daily,weekly,monthly,yearly',
        'interval' => 'required|integer|min:1',
        'nextDueDate' => 'required|date',
        'endDate' => 'nullable|date|after_or_equal:nextDueDate',
    ];

    public function mount()
    {
        $this->nextDueDate = now('Asia/Taipei')->format('Y-m-d');
        $this->fromAccountId = 1;
        $this->categoryId = 2;
    }

    /**
     * 取得當前帳本 ID。
     *
     * 從 session 讀取，而非寫死。每次呼叫都讀最新值，
     * 避免切換帳本後用到舊值。
     */
    private function currentShopId(): int
    {
        return (int) (session('current_shop_id') ?? 1);
    }
	
	/**
	 * 檢查目前登入者是否為目前租戶的 owner
	 */
	private function isOwner(): bool
	{
		return Shop::where('id', $this->currentShopId())
			->whereHas('users', function ($q) {
				$q->where('users.id', Auth::id())
				  ->where('shop_user.role', 'owner');
			})
			->exists();
	}

    public function updatedType($value)
    {
        if ($value === 'expense') {
            $this->categoryId = 2;
        } elseif ($value === 'income') {
            $this->categoryId = 70;
        } elseif ($value === 'transfer') {
            $this->categoryId = null;
            $this->toAccountId = null;
        }

        $this->closeCategoryPicker();
		$this->closeAccountPicker();
    }

    public function openCreateModal()
    {
		if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以新增定期收支');
			return;
		}
	
        $this->reset([
            'editingId', 'name', 'type', 'fromAccountId', 'toAccountId',
            'categoryId', 'amount', 'interval', 'endDate', 'memo', 'isActive'
        ]);
        $this->cycle_unit = 'yearly';
        $this->interval = 1;
        $this->nextDueDate = now('Asia/Taipei')->format('Y-m-d');
        $this->type = 'expense';
        $this->showModal = true;
    }

    public function openCategoryPicker(): void
    {
        $this->showCategoryPicker = true;
		$this->showAccountPicker = false;
        $this->accountPickerTarget = null;
    }

    public function closeCategoryPicker(): void
    {
        $this->showCategoryPicker = false;
    }

    public function selectCategory(int $categoryId): void
    {
        $this->categoryId = $categoryId;
        $this->closeCategoryPicker();
    }
	
	    public function openAccountPicker(string $target = 'from'): void
    {
        if (!in_array($target, ['from', 'to'], true)) {
            return;
        }
        $this->accountPickerTarget = $target;
        $this->showAccountPicker = true;
        $this->showCategoryPicker = false; // 互斥
    }

    public function closeAccountPicker(): void
    {
        $this->showAccountPicker = false;
        $this->accountPickerTarget = null;
    }

    /**
     * 選取帳戶並回填。
     *
     * 此處在 picker 流程補上轉帳幣別防護。
     */
    public function selectAccount(int $accountId): void
    {
        $target = $this->accountPickerTarget;
        if (!$target) {
            $this->closeAccountPicker();
            return;
        }

        if ($target === 'to') {
            $from = $this->fromAccountId
                ? FinancialAccount::where('shop_id', $this->currentShopId())->find($this->fromAccountId)
                : null;
            $to = FinancialAccount::where('shop_id', $this->currentShopId())->find($accountId);

            if ($from && $to && $from->currency !== $to->currency) {
                $this->toAccountId = null;
                $this->warning(sprintf(
                    '已清除轉入帳戶：%s 與 %s 幣別不同，無法直接轉帳',
                    $from->currency,
                    $to->currency
                ));
                $this->closeAccountPicker();
                return;
            }
        }

        if ($target === 'from') {
            $this->fromAccountId = $accountId;
        } elseif ($target === 'to') {
            $this->toAccountId = $accountId;
        }

        $this->closeAccountPicker();
    }

    public function edit($id)
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以編輯定期收支');
			return;
		}
	
		$item = TransactionTemplate::recurring()
            ->where('shop_id', $this->currentShopId())
            ->findOrFail($id);

        $this->editingId = $item->id;
        $this->name = $item->name;
        $this->type = $item->type;
        $this->fromAccountId = $item->from_account_id;
        $this->toAccountId = $item->to_account_id;
        $this->categoryId = $item->category_id;
        $this->amount = number_format((float)$item->amount, 2, '.', '');
        $this->cycle_unit = $item->cycle_unit ?? 'yearly';
        $this->interval = $item->interval ?? 1;
        $this->nextDueDate = $item->next_due_date ? $item->next_due_date->format('Y-m-d') : now()->format('Y-m-d');
        $this->endDate = $item->end_date ? $item->end_date->format('Y-m-d') : null;
        $this->memo = $item->memo ?? '';
        $this->isActive = $item->is_active;

        $this->showModal = true;
    }

    public function save()
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以儲存定期收支');
			return;
		}
	
		$this->validate();

		// 轉帳時補幣別檢查（picker 流程已擋，此處防繞過 UI 的請求）
        if ($this->type === 'transfer' && $this->fromAccountId && $this->toAccountId) {
            $from = FinancialAccount::where('shop_id', $this->currentShopId())->find($this->fromAccountId);
            $to = FinancialAccount::where('shop_id', $this->currentShopId())->find($this->toAccountId);

            if ($from && $to && $from->currency !== $to->currency) {
                $this->addError('toAccountId', sprintf(
                    '轉帳僅支援相同幣別（%s → %s 為不同幣別）',
                    $from->currency,
                    $to->currency
                ));
                return;
            }
        }
		
        $userId = Auth::id();
        if (!$userId) {
            $this->showErrorAlert('權限錯誤', '請先登入系統');
            return;
        }

        $data = [
            'shop_id' => $this->currentShopId(),
            'user_id' => $userId,
            'name' => $this->name,
            'type' => $this->type,
            'from_account_id' => $this->fromAccountId,
            'to_account_id' => $this->type === 'transfer' ? $this->toAccountId : null,
            'category_id' => $this->type !== 'transfer' ? $this->categoryId : null,
            'amount' => $this->amount,
            'is_recurring' => true, // 標記為定期收支項目
            'cycle_unit' => $this->cycle_unit,
            'interval' => $this->interval,
            'next_due_date' => $this->nextDueDate,
            'end_date' => $this->endDate ?: null,
            'memo' => $this->memo,
            'is_active' => $this->isActive,
        ];

        if ($this->editingId) {
            TransactionTemplate::where('shop_id', $this->currentShopId())
                ->recurring()
                ->findOrFail($this->editingId)
                ->update($data);
            $this->showSuccess('定期收支項目已更新');
        } else {
            TransactionTemplate::create($data);
            $this->showSuccess('定期收支項目已建立');
        }

        $this->showModal = false;
    }

    public function delete($id)
    {
		if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以刪除定期收支');
			return;
		}
	
        $item = TransactionTemplate::recurring()
            ->where('shop_id', $this->currentShopId())
            ->findOrFail($id);

        $item->delete();
        $this->showSuccess('定期收支項目已刪除');
    }

    public function getAccountsProperty()
    {
        // 轉為陣列格式，供 <x-account-select> 與 <x-choices> 使用。
        // 格式與 TransactionModal::getAccountsProperty() 一致，含 balance / currency。
        return FinancialAccount::where('is_active', true)
            ->where('shop_id', $this->currentShopId())
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => $a->calculated_balance,
                'currency' => $a->currency,
            ])
            ->toArray();
    }

    public function getCategoriesProperty()
    {
        // 只取父分類，並 eager load 同 type 的 children，
        // 供 <x-category-picker> 展開子分類使用。
        return Category::where('shop_id', $this->currentShopId())
            ->where('type', $this->type)
            ->whereNull('parent_id')
            ->with(['children' => function ($query) {
                $query->where('type', $this->type)
                      ->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();
    }

    public function getSelectedCategoryProperty()
    {
        if (!$this->categoryId) {
            return null;
        }

        return Category::with('parent')
            ->where('shop_id', $this->currentShopId())
            ->find($this->categoryId);
    }

    public function render()
    {
        $items = TransactionTemplate::recurring()
            ->where('shop_id', $this->currentShopId())
            ->orderBy('next_due_date', 'asc')
            ->paginate(10);

        return view('livewire.finance.recurring-index', [
            'items' => $items,
			'isOwner' => $this->isOwner(),
        ])->layout('components.layouts.app'); // 依照你的系統 Layout 調整
    }
}