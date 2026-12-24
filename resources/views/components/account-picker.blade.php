{{-- resources/views/components/account-picker.blade.php --}}
{{--
    共用帳戶選擇器（純呈現元件，比照 category-picker 模式）

    設計原則：
    - 不持有 Livewire 狀態，不宣告 wire:model。
    - 資料由呼叫端傳入（已含 id/name/balance/currency 的陣列或 Collection）。
    - excludeId 過濾在此元件內完成（呼叫端不需預先過濾）。
    - 選取與關閉行為以 method 名稱傳入，元件僅以 wire:click 觸發。
    - 帳戶為中性資源：選中態用中性色（bg-base-200 + border-base-content/30 + 勾勾）。

    使用範例：
        <x-account-picker
            :accounts="$this->accounts"
            :selected-id="$fromAccountId"
            pick-action="selectAccount"
            close-action="closeAccountPicker"
        />

    使用範例（轉入帳戶，排除轉出）：
        <x-account-picker
            :accounts="$this->accounts"
            :selected-id="$toAccountId"
            :exclude-id="$fromAccountId"
            pick-action="selectAccount"
            close-action="closeAccountPicker"
        />
--}}

@props([
    'accounts' => [],
    'selectedId' => null,
    'excludeId' => null,
    'pickAction' => 'selectAccount',
    'closeAction' => null,
    'showHeader' => true,
    'height' => 420,
    'showBalance' => true,
])

@php
    $items = collect($accounts)
        ->reject(fn ($acc) => $excludeId && (int) $acc['id'] === (int) $excludeId)
        ->values();
@endphp

<div class="w-full flex flex-col" style="height: {{ (int) $height }}px;">
    <div class="flex flex-col h-full">

        {{-- ==================== Header ==================== --}}
        @if ($showHeader)
            <div class="flex items-center justify-between px-4 py-3 border-b shrink-0">
                <div class="flex items-center gap-2">
                    <span class="w-1 h-5 rounded-full bg-tx-expense"></span>
                    <span class="text-sm font-bold tracking-wider text-tx-expense">選擇帳戶</span> {{-- 字體顏色借用 tx-expense --}}
                </div>

                @if ($closeAction)
                    <button
                        type="button"
                        wire:click="{{ $closeAction }}"
                        class="p-1.5 rounded-lg hover:bg-base-200 transition-colors text-base-content song-interactive"
                        title="關閉"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                @endif
            </div>
        @endif

        {{-- ==================== 帳戶列表 ==================== --}}
        <div class="flex-1 overflow-y-auto px-4 py-3 space-y-2">
            @if ($items->isNotEmpty())
                @foreach ($items as $account)
                    @php $isSelected = $selectedId && (int) $selectedId === (int) $account['id']; @endphp
                    <button
                        type="button"
                        wire:click="{{ $pickAction }}({{ $account['id'] }})"
                        class="relative w-full flex items-center justify-between gap-3 p-3 rounded-xl border transition-all text-left song-interactive
                            {{ $isSelected
                                ? 'bg-base-200 border-base-content/30'
                                : 'bg-base-200/50 hover:bg-base-200 border-transparent' }}"
                    >
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-1.5 min-w-0">
                                <span class="text-sm font-bold truncate text-base-content">{{ $account['name'] }}</span>
                                <span class="text-[10px] font-medium shrink-0 text-base-content/50">{{ $account['currency'] ?? '' }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            @if ($showBalance)
                                <span class="text-xs font-bold text-base-content/70 whitespace-nowrap">
                                    {{ $account['currency'] ?? '' }} {{ number_format($account['balance'] ?? 0, 0) }}
                                </span>
                            @endif
                            @if ($isSelected)
                                <span class="text-base-content">
                                    <x-icon name="o-check-circle" class="w-5 h-5" />
                                </span>
                            @endif
                        </div>
                    </button>
                @endforeach
            @else
                {{-- 空狀態 --}}
                <div class="flex flex-col items-center justify-center h-full py-12">
                    <x-icon name="o-wallet" class="w-12 h-12 mb-4 text-base-content/40" />
                    <p class="font-medium text-sm text-base-content/70">還沒有可選的帳戶</p>
                    <p class="text-xs text-base-content/50 mt-1">請先到帳戶管理建立帳戶</p>
                </div>
            @endif
        </div>

        {{-- ==================== Footer ==================== --}}
        <div class="px-4 py-3 border-t shrink-0">
            @if ($closeAction)
                <button
                    type="button"
                    wire:click="{{ $closeAction }}"
                    class="w-full py-2.5 rounded-xl font-medium text-sm bg-base-200 hover:bg-base-300 text-base-content song-interactive"
                >
                    取消
                </button>
            @else
                <button
                    type="button"
                    wire:click="$set('showAccountPicker', false)"
                    class="w-full py-2.5 rounded-xl font-medium text-sm bg-base-200 hover:bg-base-300 text-base-content song-interactive"
                >
                    取消
                </button>
            @endif
        </div>
    </div>
</div>