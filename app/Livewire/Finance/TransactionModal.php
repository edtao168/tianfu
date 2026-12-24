<?php
// filepath: app/Livewire/Finance/TransactionModal.php

namespace App\Livewire\Finance;

use Livewire\Component;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use App\Models\FinancialAccount;
use App\Models\Category;
use App\Models\Transaction;
use App\Models\TransactionTemplate;
use App\Traits\WithAlert;
use App\Traits\WithDateNavigation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class TransactionModal extends Component
{
    use WithFileUploads, WithDateNavigation, WithAlert;

    public bool $showTransactionModal = false;
    public bool $showTemplateModal = false;
    public bool $showTemplateListModal = false;
    public bool $showTemplateList = false;
    public bool $showCategoryPicker = false;
    public bool $isTemplateCategoryPicker = false;
    public ?string $categoryPickerReturnTo = null;
	public bool $showAccountPicker = false;
    public ?string $accountPickerTarget = null; // 'from' | 'to' | 'templateFrom' | 'templateTo'

    public ?int $transactionId = null;
    public bool $canModifyCurrentTransaction = true;
    public string $type = 'expense';
    public ?int $fromAccountId = null;
    public ?int $toAccountId = null;
    public ?int $categoryId = null;
    public string $amount = '';
    public string $recordedAt = '';
    public string $memo = '';

    public $photo;
    public ?string $existingPhotoPath = null;

    public ?int $editingTemplateId = null;
    public string $templateType = 'expense';
    public string $templateName = '';
    public ?int $templateFromAccountId = null;
    public ?int $templateToAccountId = null;
    public ?int $templateCategoryId = null;
    public string $templateMemo = '';

    public function mount()
    {
        $this->dateMode = 'day';
        $now = Carbon::now('Asia/Taipei');
        $this->currentDate = $now->format('Y-m-d');
        $this->recordedAt = $now->format('Y-m-d\TH:i');

        $this->categoryId = 2;
        $this->fromAccountId = 1;
        $this->type = 'expense';
        $this->updatedType('expense');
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
     * 檢查目前登入者是否為該交易的建立者（owner 亦不豁免）。
     */
    private function isTransactionCreator(Transaction $transaction, ?int $userId = null): bool
    {
        $currentUserId = $userId ?? Auth::id();
        if (!$currentUserId) {
            return false;
        }

        return (int) $transaction->user_id === (int) $currentUserId;
    }

    public function onDateChanged(): void
    {
        $timePart = strlen($this->recordedAt) >= 16
            ? substr($this->recordedAt, 11, 5)
            : now('Asia/Taipei')->format('H:i');

        $this->recordedAt = "{$this->currentDate}T{$timePart}";
    }

    #[On('open-transaction-modal')]
    public function openModal($transactionId = null)
    {
        $this->resetForm();
        $this->showTemplateList = false;

        if ($transactionId) {
            $userId = Auth::id();
            if (!$userId) {
                $this->showErrorAlert('權限不足', '請先登入系統');
                $this->showTransactionModal = false;
                return;
            }

            $transaction = Transaction::where('shop_id', $this->currentShopId())
                ->find($transactionId);

            if (!$transaction) {
                $this->showErrorAlert('操作錯誤', '交易記錄不存在');
                $this->showTransactionModal = false;
                return;
            }

            if (!$this->isTransactionCreator($transaction, (int) $userId)) {
                $this->canModifyCurrentTransaction = false;
                $this->showErrorAlert('權限不足', '您只能修改或刪除自己建立的交易');
                $this->showTransactionModal = false;
                return;
            }

            $this->canModifyCurrentTransaction = true;
            $this->transactionId = $transaction->id;
            $this->type = $transaction->type;

            if ($transaction->type === 'income') {
                $this->fromAccountId = $transaction->to_account_id;
                $this->toAccountId = null;
            } elseif ($transaction->type === 'expense') {
                $this->fromAccountId = $transaction->from_account_id;
                $this->toAccountId = null;
            } else {
                $this->fromAccountId = $transaction->from_account_id;
                $this->toAccountId = $transaction->to_account_id;
            }

            $this->categoryId = $transaction->category_id;
            $this->amount = number_format((float)$transaction->amount, 2, '.', '');

            $dt = Carbon::parse($transaction->recorded_at);
            $this->currentDate = $dt->format('Y-m-d');
            $this->recordedAt = $dt->format('Y-m-d\TH:i');
            $this->memo = $transaction->memo ?? '';
            $this->existingPhotoPath = $transaction->photo_path;
        } else {
            $this->canModifyCurrentTransaction = true;
            $now = now('Asia/Taipei');
            $this->currentDate = $now->format('Y-m-d');
            $this->recordedAt = $now->format('Y-m-d\TH:i');

            $this->type = 'expense';
            $this->fromAccountId = 1;
            $this->toAccountId = null;
            $this->categoryId = 2;
            $this->amount = '';
            $this->memo = '';
            $this->existingPhotoPath = null;
        }

        $this->showTransactionModal = true;
        $this->dispatch('focus-amount-input');
    }

    public function updatedFromAccountId($value)
    {
        unset($this->accounts);

        if ($this->type === 'transfer' && $this->toAccountId) {
            $from = FinancialAccount::find($value);
            $to = FinancialAccount::find($this->toAccountId);

            if ($from && $to && $from->currency !== $to->currency) {
                $this->toAccountId = null;
                $this->warning(sprintf(
                    '已清除轉入帳戶：%s 與 %s 幣別不同，無法直接轉帳',
                    $from->currency,
                    $to->currency
                ));
            }
        }
    }

    public function updatedToAccountId($value)
    {
        unset($this->accounts);
    }

    public function updatedType($value)
    {
        if ($value === 'expense') {
            $this->fromAccountId = 1;
            $this->toAccountId = null;
            $this->categoryId = 2;
        } elseif ($value === 'income') {
            $this->fromAccountId = 1;
            $this->toAccountId = null;
            $this->categoryId = 70;
        } elseif ($value === 'transfer') {
            $this->fromAccountId = 2;
            $this->toAccountId = null;
            $this->categoryId = null;
        }
		$this->closeAccountPicker(); // 型別切換時關閉帳戶 picker
    }

    public function updatedTemplateType($value)
    {
        if ($value === 'expense') {
            $this->templateFromAccountId = 1;
            $this->templateToAccountId = null;
            $this->templateCategoryId = 2;
        } elseif ($value === 'income') {
            $this->templateFromAccountId = 1;
            $this->templateToAccountId = null;
            $this->templateCategoryId = 70;
        } elseif ($value === 'transfer') {
            $this->templateFromAccountId = 2;
            $this->templateToAccountId = null;
            $this->templateCategoryId = null;
        }
    }

    public function updatedTemplateFromAccountId($value)
    {
        if ($this->templateType === 'transfer' && $this->templateToAccountId === $value) {
            $this->templateToAccountId = null;
        }
        unset($this->accounts);
    }

    public function incrementAmount()
    {
        $current = (float) $this->amount;
        $this->amount = number_format($current + 100, 2, '.', '');
    }

    public function decrementAmount()
    {
        $current = (float) $this->amount;
        if ($current > 0) {
            $newAmount = max(0, $current - 100);
            $this->amount = number_format($newAmount, 2, '.', '');
        }
    }

    public function changeDate($direction)
    {
        $currentDate = Carbon::parse($this->recordedAt);
        if ($direction === -1) {
            $currentDate->subDay();
        } else {
            $currentDate->addDay();
        }
        $this->recordedAt = $currentDate->format('Y-m-d\TH:i');
    }

    public function openCategoryPicker($forTemplate = false)
    {
        $this->isTemplateCategoryPicker = $forTemplate;
        $this->categoryPickerReturnTo = $forTemplate ? 'template' : 'transaction';
        $this->showCategoryPicker = true;
		$this->showAccountPicker = false;
		$this->accountPickerTarget = null;
    }

    public function selectCategory($categoryId)
    {
        if ($this->isTemplateCategoryPicker) {
            $this->templateCategoryId = $categoryId;
        } else {
            $this->categoryId = $categoryId;
        }

        $this->closeCategoryPicker();
    }

    public function closeCategoryPicker(): void
    {
        $this->showCategoryPicker = false;
        $this->categoryPickerReturnTo = null;
        $this->isTemplateCategoryPicker = false;
    }
	
	    /**
     * 開啟帳戶選擇器。
     *
     * target: 'from' | 'to' | 'templateFrom' | 'templateTo'
     */
    public function openAccountPicker(string $target = 'from'): void
    {
        $allowed = ['from', 'to', 'templateFrom', 'templateTo'];
        if (!in_array($target, $allowed, true)) {
            return;
        }

        $this->accountPickerTarget = $target;
        $this->showAccountPicker = true;
        // 開啟帳戶 picker 時，確保類別 picker 關閉（同層切換，避免兩個分支同時為 true）
        $this->showCategoryPicker = false;
    }

    public function closeAccountPicker(): void
    {
        $this->showAccountPicker = false;
        $this->accountPickerTarget = null;
    }

    /**
     * 選取帳戶並回填對應欄位。
     *
     * 補強：回填「轉入」欄位時，若轉出已選且幣別不同 → 拒填 + warning。
     * （回填「轉出」時，仍由既有 updatedFromAccountId() 負責幣別檢查，不重複。）
     */
    public function selectAccount(int $accountId): void
    {
        $target = $this->accountPickerTarget;

        if (!$target) {
            $this->closeAccountPicker();
            return;
        }

        // 轉入／範本轉入：先檢查幣別
        if (in_array($target, ['to', 'templateTo'], true)) {
            $fromId = $target === 'to' ? $this->fromAccountId : $this->templateFromAccountId;
            $from = $fromId ? FinancialAccount::where('shop_id', $this->currentShopId())->find($fromId) : null;
            $to = FinancialAccount::where('shop_id', $this->currentShopId())->find($accountId);

            if ($from && $to && $from->currency !== $to->currency) {
                // 清空對應 to 欄位，避免殘留不合法組合
                if ($target === 'to') {
                    $this->toAccountId = null;
                } else {
                    $this->templateToAccountId = null;
                }
                $this->warning(sprintf(
                    '已清除轉入帳戶：%s 與 %s 幣別不同，無法直接轉帳',
                    $from->currency,
                    $to->currency
                ));
                $this->closeAccountPicker();
                return;
            }
        }

        // 回填
        match ($target) {
            'from' => $this->fromAccountId = $accountId,
            'to' => $this->toAccountId = $accountId,
            'templateFrom' => $this->templateFromAccountId = $accountId,
            'templateTo' => $this->templateToAccountId = $accountId,
            default => null,
        };

        $this->closeAccountPicker();
    }

    public function getSelectedCategoryProperty()
    {
        if ($this->categoryId) {
            return Category::with('parent')->find($this->categoryId);
        }
        return null;
    }

    public function getSelectedTemplateCategoryProperty()
    {
        if ($this->templateCategoryId) {
            return Category::with('parent')->find($this->templateCategoryId);
        }
        return null;
    }

    public function getCurrentAccountBalance()
    {
        if (!$this->fromAccountId) {
            return 0;
        }

        $account = FinancialAccount::where('id', $this->fromAccountId)
            ->where('shop_id', $this->currentShopId())
            ->first();

        return $account ? $account->calculated_balance : 0;
    }

    private function resetForm()
    {
        $this->transactionId = null;
        $this->canModifyCurrentTransaction = true;
        $this->amount = '';
        $this->photo = null;
        $this->existingPhotoPath = null;
    }

    public function resetTemplateForm()
    {
        $this->reset([
            'editingTemplateId', 'templateType', 'templateName',
            'templateFromAccountId', 'templateToAccountId',
            'templateCategoryId', 'templateMemo'
        ]);
        $this->templateType = 'expense';
        $this->templateFromAccountId = 1;
        $this->templateCategoryId = 2;
    }

    public function getAccountsProperty()
    {
        return FinancialAccount::where('is_active', true)
            ->where('shop_id', $this->currentShopId())
            ->get()
            ->map(fn($a) => [
                'id' => $a->id,
                'name' => $a->name,
                'balance' => $a->calculated_balance,
                'currency' => $a->currency
            ])
            ->toArray();
    }

    public function getFilteredCategoriesProperty()
    {
        $isTemplateContext = $this->categoryPickerReturnTo === 'template'
            || $this->isTemplateCategoryPicker;

        $type = $isTemplateContext
            ? ($this->templateType ?? 'expense')
            : $this->type;

        return Category::where('shop_id', $this->currentShopId())
            ->where('type', $type)
            ->whereNull('parent_id')
            ->with(['children' => function($query) use ($type) {
                $query->where('type', $type)
                      ->orderBy('sort_order');
            }])
            ->orderBy('sort_order')
            ->get();
    }

    public function getTemplatesProperty()
    {
        return TransactionTemplate::standard()
            ->where('shop_id', $this->currentShopId())
            ->orderBy('name')
            ->get()
            ->toArray();
    }

    public function openTemplateList()
    {
        $this->showTemplateListModal = true;
    }

    public function applyTemplate($templateId)
    {
        $template = TransactionTemplate::findOrFail($templateId);
        $this->type = $template->type;
        $this->amount = number_format((float)$template->amount, 2, '.', '');
        $this->fromAccountId = $template->from_account_id;
        $this->toAccountId = $template->to_account_id;
        $this->categoryId = $template->category_id;
        $this->memo = $template->memo ?? '';

        $this->showTemplateListModal = false;
        $this->showSuccess('已套用範本：' . $template->name);
    }

    public function deleteTemplate($templateId)
    {
        $template = TransactionTemplate::findOrFail($templateId);
        $template->delete();
        $this->showSuccess('範本已刪除');
    }

    public function editTemplate($templateId)
    {
        $template = TransactionTemplate::findOrFail($templateId);
        $this->editingTemplateId = $template->id;
        $this->templateType = $template->type;
        $this->templateName = $template->name;
        $this->templateFromAccountId = $template->from_account_id;
        $this->templateToAccountId = $template->to_account_id;
        $this->templateCategoryId = $template->category_id;
        $this->templateMemo = $template->memo ?? '';

        $this->showTemplateListModal = false;
        $this->dispatch('open-template-modal');
    }

    public function saveAsTemplate()
    {
        $this->validate([
            'templateName' => 'required|string|max:50',
            'amount' => 'numeric|gte:0',
            'templateFromAccountId' => 'required|exists:financial_accounts,id',
        ]);

        if ($this->templateType === 'transfer') {
            $this->validate([
                'templateToAccountId' => 'required|exists:financial_accounts,id|different:templateFromAccountId',
            ]);
        } else {
            $this->validate([
                'templateCategoryId' => 'required|exists:categories,id',
            ]);
        }

        $userId = Auth::id();
        if (!$userId) {
            $this->showErrorAlert('權限錯誤', '請先登入才能儲存範本');
            return;
        }

        $amount = (float) $this->amount;
        if ($amount < 0) {
            $this->showErrorAlert('操作錯誤', '金額必須大於 0');
            return;
        }

        $templateData = [
            'user_id' => $userId,
            'shop_id' => $this->currentShopId(),
            'type' => $this->templateType,
            'name' => $this->templateName,
            'amount' => $amount,
            'from_account_id' => $this->templateFromAccountId,
            'to_account_id' => $this->templateType === 'transfer' ? $this->templateToAccountId : null,
            'category_id' => $this->templateType !== 'transfer' ? $this->templateCategoryId : null,
            'memo' => $this->templateMemo ?? '',
        ];

        if ($this->editingTemplateId) {
            TransactionTemplate::findOrFail($this->editingTemplateId)->update($templateData);
            $this->showSuccess('範本已更新！');
        } else {
            TransactionTemplate::create($templateData);
            $this->showSuccess('範本已儲存！');
        }

        $this->showTemplateModal = false;
        $this->showTransactionModal = true;
    }

    public function executeSaveProcedure()
    {
        $userId = Auth::id();
        if (!$userId) {
            throw new \Exception('請先登入才能記帳');
        }

        $rules = [
            'fromAccountId' => 'required|exists:financial_accounts,id',
            'amount' => 'required|numeric|gt:0',
            'recordedAt' => 'required|date',
            'photo' => 'nullable|image|max:5120',
        ];

        if ($this->type === 'transfer') {
            $rules['toAccountId'] = 'required|exists:financial_accounts,id|different:fromAccountId';
        } else {
            $rules['categoryId'] = 'required|exists:categories,id';
        }

        $this->validate($rules);

        $finalPhotoPath = $this->existingPhotoPath;
        if ($this->photo) {
            if ($this->existingPhotoPath) {
                Storage::disk('public')->delete($this->existingPhotoPath);
            }
            $finalPhotoPath = $this->photo->store('transactions', 'public');
        }

        // 在 closure 外先取 shopId，避免 closure 內多次呼叫 session()
        $shopId = $this->currentShopId();

        DB::transaction(function () use ($userId, $finalPhotoPath, $shopId) {
            // 編輯模式：先確認只能改自己的交易
            if ($this->transactionId) {
                $this->assertCanModifyTransaction($this->transactionId, $shopId, (int) $userId);
            }

            // 1. 轉帳模式
            if ($this->type === 'transfer') {
                $fromAccount = FinancialAccount::where('id', $this->fromAccountId)
                    ->where('shop_id', $shopId)
                    ->lockForUpdate()->firstOrFail();
                $toAccount = FinancialAccount::where('id', $this->toAccountId)
                    ->where('shop_id', $shopId)
                    ->lockForUpdate()->firstOrFail();

                if ($fromAccount && $toAccount && $fromAccount->currency !== $toAccount->currency) {
                    throw new \Exception(sprintf(
                        '轉帳僅支援相同幣別（%s → %s 為不同幣別，請改用「支出」與「收入」分別記錄）',
                        $fromAccount->currency,
                        $toAccount->currency
                    ));
                }

                $availableBalance = $fromAccount->calculated_balance;

                if ($this->transactionId) {
                    $original = Transaction::where('shop_id', $shopId)
                        ->find($this->transactionId);

                    if ($original) {
                        if ($original->type === 'transfer' && $original->from_account_id == $this->fromAccountId) {
                            $availableBalance = bcadd($availableBalance, $original->amount, 4);
                        }
                        if ($original->type === 'income' && $original->to_account_id == $this->fromAccountId) {
                            $availableBalance = bcsub($availableBalance, $original->amount, 4);
                        }
                        if ($original->type === 'expense' && $original->from_account_id == $this->fromAccountId) {
                            $availableBalance = bcadd($availableBalance, $original->amount, 4);
                        }
                    }
                }

                if (bccomp($availableBalance, $this->amount, 4) < 0) {
                    throw new \Exception(sprintf(
                        '「%s」餘額不足，目前可用 %s，需要 %s',
                        $fromAccount->name,
                        number_format((float) $availableBalance, 2),
                        number_format((float) $this->amount, 2)
                    ));
                }

                Transaction::updateOrCreate(
                    ['id' => $this->transactionId, 'shop_id' => $shopId],
                    [
                        'user_id' => $userId,
                        'type' => 'transfer',
                        'from_account_id' => $this->fromAccountId,
                        'to_account_id' => $this->toAccountId,
                        'category_id' => null,
                        'amount' => $this->amount,
                        'recorded_at' => $this->recordedAt,
                        'memo' => $this->memo,
                        'photo_path' => $finalPhotoPath,
                    ]
                );
            }
            // 2. 支出 / 收入模式
            else {
                FinancialAccount::where('id', $this->fromAccountId)
                    ->where('shop_id', $shopId)
                    ->lockForUpdate()->firstOrFail();

                if ($this->type === 'expense') {
                    Transaction::updateOrCreate(
                        ['id' => $this->transactionId, 'shop_id' => $shopId],
                        [
                            'user_id' => $userId,
                            'type' => 'expense',
                            'from_account_id' => $this->fromAccountId,
                            'to_account_id' => null,
                            'category_id' => $this->categoryId,
                            'amount' => $this->amount,
                            'recorded_at' => $this->recordedAt,
                            'memo' => $this->memo,
                            'photo_path' => $finalPhotoPath,
                        ]
                    );
                } else { // income
                    Transaction::updateOrCreate(
                        ['id' => $this->transactionId, 'shop_id' => $shopId],
                        [
                            'user_id' => $userId,
                            'type' => 'income',
                            'from_account_id' => null,
                            'to_account_id' => $this->fromAccountId,
                            'category_id' => $this->categoryId,
                            'amount' => $this->amount,
                            'recorded_at' => $this->recordedAt,
                            'memo' => $this->memo,
                            'photo_path' => $finalPhotoPath,
                        ]
                    );
                }
            }
        });
    }

    public function saveTransaction()
    {
        try {
            $this->executeSaveProcedure();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->showErrorAlert('操作錯誤', $e->getMessage());
            return;
        }

        $this->showTransactionModal = false;
        $this->dispatch('refresh-data');
        $this->dispatch('refresh-transaction-list');
        $this->showSuccess('交易已成功儲存！');
    }

    public function saveAndKeepOpen()
    {
        try {
            $this->executeSaveProcedure();
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            $this->showErrorAlert('操作錯誤', $e->getMessage());
            return;
        }

        $keep = [
            'type', 'fromAccountId', 'toAccountId',
            'categoryId', 'recordedAt', 'memo'
        ];

        $saved = [];
        foreach ($keep as $key) {
            $saved[$key] = $this->$key;
        }

        $this->transactionId = null;
        $this->amount = '';
        $this->photo = null;
        $this->existingPhotoPath = null;

        foreach ($saved as $key => $value) {
            $this->$key = $value;
        }

        $this->dispatch('refresh-data');
        $this->dispatch('refresh-transaction-list');
        $this->showSuccess('儲存成功，請繼續操作！');
    }

    public function openTemplateModalFromTransaction()
    {
        $this->templateType = $this->type;
        $this->templateFromAccountId = $this->fromAccountId;
        $this->templateToAccountId = $this->toAccountId;
        $this->templateCategoryId = $this->categoryId;
        $this->templateMemo = $this->memo;

        $this->showTransactionModal = false;
        $this->showTemplateListModal = false;
        $this->showTemplateModal = true;
    }

    public function openTemplateModalFromList()
    {
        $this->showTemplateListModal = false;
        $this->resetTemplateForm();
        $this->dispatch('open-template-modal');
    }

    #[On('open-template-modal')]
    public function onOpenTemplateModal()
    {
        $this->showTransactionModal = false;
        $this->showTemplateModal = true;
    }

    public function openTemplateModal()
    {
        $this->resetTemplateForm();
        $this->showTransactionModal = false;
        $this->showTemplateListModal = false;
        $this->showTemplateModal = true;
    }

    public function swapAccounts()
    {
        $temp = $this->fromAccountId;
        $this->fromAccountId = $this->toAccountId;
        $this->toAccountId = $temp;
    }

    private function assertCanModifyTransaction(int $transactionId, int $shopId, int $userId): void
    {
        $transaction = Transaction::where('shop_id', $shopId)
            ->where('id', $transactionId)
            ->lockForUpdate()
            ->first();

        if (!$transaction) {
            throw new \Exception('交易記錄不存在');
        }

        if (!$this->isTransactionCreator($transaction, $userId)) {
            throw new \Exception('您只能修改自己建立的交易');
        }
    }

    public function deleteTransaction()
    {
        $userId = Auth::id();
        if (!$userId) {
            $this->showErrorAlert('權限錯誤', '請先登入才能刪除記錄');
            return;
        }

        if (!$this->transactionId) {
            $this->showErrorAlert('操作錯誤', '找不到要刪除的記錄');
            return;
        }

        try {
            $shopId = $this->currentShopId();  // 先取

            DB::transaction(function () use ($userId, $shopId) {
                $transaction = Transaction::where('shop_id', $shopId)
                    ->where('id', $this->transactionId)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (!$this->isTransactionCreator($transaction, (int) $userId)) {
                    throw new \Exception('您只能刪除自己建立的交易');
                }

                if ($transaction->photo_path) {
                    Storage::disk('public')->delete($transaction->photo_path);
                }

                $transaction->delete();
            });

            $this->showTransactionModal = false;
            $this->dispatch('refresh-transaction-list');
            $this->dispatch('refresh-data');
            $this->showSuccess('記錄已成功刪除！');

        } catch (\Exception $e) {
            $this->showErrorAlert('刪除失敗', $e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.finance.transaction-modal', [
            'templates' => $this->templates,
            'selectedCategory' => $this->selectedCategory,
            'selectedTemplateCategory' => $this->selectedTemplateCategory,
        ]);
    }
}