{{-- resources/views/components/account-select.blade.php --}}
{{--
    已選帳戶顯示列（純呈現元件，選項 A：.input 輸入框風）

    設計原則（比照 category-display-card / category-picker）：
    - 不持有 Livewire 狀態，不宣告 wire:model。
    - 資料由呼叫端傳入（accounts 陣列、selectedAccountId）。
    - 點擊行為以 method 名稱傳入（pickerAction），元件僅以 wire:click 觸發。
    - 視覺套用 .input（宋式金線邊框 + 輸入框底色），與表單其他輸入框一致。
    - 帳戶為中性資源，不使用 tx-expense/income/transfer 主題色。

    使用範例（TransactionModal 主表單）：
        <x-account-select
            picker-action="openAccountPicker('from')"
            :accounts="$this->accounts"
            :selected-account-id="$fromAccountId"
            label="帳戶"
        />

    使用範例（轉入帳戶，排除轉出、不顯示餘額）：
        <x-account-select
            picker-action="openAccountPicker('to')"
            :accounts="$this->accounts"
            :selected-account-id="$toAccountId"
            :exclude-id="$fromAccountId"
            :show-balance="false"
            label="轉入賬戶"
            placeholder="選擇目標帳戶"
        />
--}}

@props([
    'pickerAction' => null,        // 必填：點擊時觸發的 Livewire method（含參數）
    'accounts' => [],              // 帳戶清單陣列（id/name/balance/currency）
    'selectedAccountId' => null,   // 當前選中的帳戶 ID
    'excludeId' => null,           // 僅用於判斷「選中帳戶是否被排除」，列表過濾由 picker 負責
    'showBalance' => true,         // 是否在右側顯示餘額
    'label' => null,               // 列上方標籤文字
    'placeholder' => '選擇帳戶',
])

@php
    $items = collect($accounts);

    // 選中帳戶（若被 excludeId 排除則視為未選中，避免顯示不該出現的帳戶）
    $selectedAccount = $selectedAccountId && $selectedAccountId != $excludeId
        ? $items->firstWhere('id', $selectedAccountId)
        : null;
@endphp

<div {{ $attributes->merge(['class' => 'w-full']) }}>
    @if ($label)
        <label class="block text-xs font-bold mb-1 text-base-content">{{ $label }}</label>
    @endif

    <div
        class="input w-full h-auto px-3 py-2 flex items-center justify-between gap-2 rounded-xl song-interactive
               {{ $pickerAction ? 'cursor-pointer' : '' }}"
        @if ($pickerAction) wire:click="{{ $pickerAction }}" @endif
        role="button"
        tabindex="0"
    >
        {{-- 左側：選中帳戶名稱 + 幣別，或 placeholder --}}
        <div class="min-w-0 flex-1 text-left">
            @if ($selectedAccount)
                <div class="flex items-center gap-1.5 min-w-0">
                    <span class="text-sm font-bold truncate text-base-content">
                        {{ $selectedAccount['name'] }}
                    </span>
                    <span class="text-[10px] font-medium shrink-0 text-base-content/50">
                        {{ $selectedAccount['currency'] ?? '' }}
                    </span>
                </div>
            @else
                <span class="text-sm text-base-content/50">{{ $placeholder }}</span>
            @endif
        </div>

        {{-- 右側：餘額（可選） + 箭頭 --}}
        <div class="flex items-center gap-2 shrink-0">
            @if ($showBalance && $selectedAccount)
                <span class="text-xs font-bold text-base-content/70 whitespace-nowrap">
                    {{ $selectedAccount['currency'] ?? '' }} {{ number_format($selectedAccount['balance'] ?? 0, 0) }}
                </span>
            @endif
            <x-icon name="o-chevron-down" class="w-4 h-4 text-base-content/40" />
        </div>
    </div>

    {{-- 沿用舊有 @error 行為：錯誤訊息掛在 selectedAccountId 對應的欄位名由父層控制，
         此處不硬綁欄位名，改由父層自行顯示（TransactionModal/RecurringIndex 已有 @error 區塊）。 --}}
</div>