{{-- resources/views/livewire/finance/transaction-index.blade.php --}}

<div class="max-w-7xl mx-auto px-0 sm:px-6 lg:px-8 py-6 text-base-content space-y-6">
    <div class="sticky top-0 z-10 backdrop-blur-md bg-base-100/80 pt-2 pb-4 border-b border-base-200">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="hidden sm:block">
                    <h1 class="text-2xl font-bold text-base-content tracking-wide">記帳流水明細</h1>
                    <p class="text-sm opacity-70 mt-1">支出是撬動未來的槓桿，負債是抵禦通膨的盾牌，收入是維持生存的戰果。</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                {{-- 🎯 搜尋框與即時載入狀態指示燈 --}}
                <div class="relative w-full sm:w-64">
                    <x-input
                        wire:model.live.debounce.300ms="search"
                        icon="o-magnifying-glass"
                        placeholder="搜索類別、備註..."
                        clearable
                        class="input-sm border-base-300 pr-8"
                    />

                    {{-- 🎯 當 search 正在背景查詢時顯示的小動畫 (絕對定位在輸入框右側) --}}
                    <div wire:loading wire:target="search" class="absolute right-8 top-2.5 pointer-events-none">
                        <span class="loading loading-spinner loading-xs text-primary"></span>
                    </div>
                </div>

                <x-button label="篩選明細" icon="o-funnel" class=" song-interactive {{ $showFilters ? 'btn-neutral' : 'btn-purple border border-base-300' }}" wire:click="$toggle('showFilters')" />
            </div>
        </div>

        {{-- 🎯 額外的小提示：若正在搜尋時，也可以在下方顯示文字提示（選用） --}}
        <div wire:loading wire:target="search" class="text-xs text-primary mt-2 flex items-center gap-1.5 animate-pulse">
            <span class="loading loading-spinner loading-xs"></span>
            <span>正在搜尋相關紀錄...</span>
        </div>

        {{-- 日期導覽 + 粒度切換 + 期間收支 --}}
        <div class="mt-4 space-y-3">
            {{-- 日期導覽：type 跟隨 dateMode --}}
            <x-date-nav
                model="currentDate"
                :type="$dateMode"
                :display="$dateDisplay"
                :isCurrent="$isCurrent"
                :disableNext="$isCurrent"
            />

            {{-- 粒度切換（日 / 月 / 年） --}}
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-1.5">
                    <span class="text-xs font-bold opacity-60 tracking-wider">粒度</span>
                    <div class="join border border-base-300 rounded-lg overflow-hidden shadow-sm">
                        @foreach(['day' => '日', 'month' => '月', 'year' => '年'] as $mode => $label)
                            <button
                                wire:click="$set('dateMode', '{{ $mode }}')"
                                class="btn btn-xs join-item song-interactive {{ $dateMode === $mode ? 'btn-neutral' : 'btn-ghost' }}"
                            >
                                {{ $label }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- 期間收支數據卡片 (1:1 雙欄) --}}
            <div class="grid grid-cols-2 gap-2">
                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-emerald-500/10 border border-emerald-500/20">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-xs font-semibold text-emerald-600 dark:text-emerald-400">收入</span>
                    </div>
                    <span class="font-mono font-extrabold text-xs sm:text-sm text-emerald-600 dark:text-emerald-400 truncate ml-1">
                        +{{ $baseSymbol }}{{ $totalIncome }}
                    </span>
                </div>

                <div class="flex items-center justify-between px-3 py-2 rounded-xl bg-rose-500/10 border border-rose-500/20">
                    <div class="flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                        <span class="text-xs font-semibold text-rose-600 dark:text-rose-400">支出</span>
                    </div>
                    <span class="font-mono font-extrabold text-xs sm:text-sm text-rose-600 dark:text-rose-400 truncate ml-1">
                        -{{ $baseSymbol }}{{ $totalExpense }}
                    </span>
                </div>
            </div>
        </div>

        {{-- 動態展開的進階篩選面板 --}}
		@if($showFilters)
			<div class="mt-4 bg-base-200/50 p-5 rounded-2xl border border-base-200 shadow-sm transition-all duration-300 animate-fadeIn">

				<div class="grid grid-cols-1 sm:grid-cols-4 gap-4">

					{{-- 1. 貨幣 --}}
					<x-select label="貨幣種類" wire:model.live="searchCurrency" placeholder="全部貨幣"
							  :options="collect($currencies)->map(fn($info, $code) => ['id' => $code, 'name' => $info['name']])->toArray()"
							  class="select-sm" inline />

					{{-- 2. 帳戶 --}}
					<x-select label="資產帳戶" wire:model.live="searchAccountId" placeholder="全部帳戶"
							  :options="$accounts->map(fn($a) => ['id' => $a->id, 'name' => $a->name.' ('.$a->currency.')'])->toArray()"
							  class="select-sm" inline />

					{{-- 3. 收支性質 --}}
					<x-select label="收支性質" wire:model.live="searchType" placeholder="全部性質"
							  :options="[['id' => 'expense', 'name' => '支出'], ['id' => 'income', 'name' => '收入']]"
							  class="select-sm" inline />

					{{-- 4. 收支分類：收支同列，子類全形空白縮排（不含假的分隔選項） --}}
					<div class="form-control w-full">
						@php
							$parentByType = $categories->whereNull('parent_id')->sortBy('sort_order')->groupBy('type');
							$childMap     = $categories->whereNotNull('parent_id')->groupBy('parent_id');

							$groupedOptions = [];
							foreach (['expense' => '支出', 'income' => '收入'] as $typeKey => $typeLabel) {
								// 不用假選項；分組僅靠縮排與父類名稱辨識
								foreach ($parentByType->get($typeKey, collect()) as $p) {
									$groupedOptions[] = ['id' => $p->id, 'name' => $p->name];
									foreach ($childMap->get($p->id, collect()) as $c) {
										$groupedOptions[] = ['id' => $c->id, 'name' => '　　' . $c->name];
									}
								}
							}
						@endphp

						<x-select
							wire:model.live="searchCategoryId"
							label="收支分類"
							placeholder="全部分類"
							:options="$groupedOptions"
							class="select-sm"
							inline
						/>
					</div>
				</div>
			</div>
		@endif
    </div>

    {{-- 🎯 核心優化：使用 wire:loading.class 讓搜尋時列表自動呈現半透明過渡，提升科技感與流暢度 --}}
    <div class="space-y-6 transition-all duration-200" wire:loading.class="opacity-40 scale-[0.99]" wire:target="search">
        @forelse($groupedTransactions as $groupKey => $dayTransactions)
            @php
                // 依 groupFormat 解析 groupKey：
                //   year 模式：groupKey = 'Y-m'（如 2026-11）
                //   day/month 模式：groupKey = 'Y-m-d'（如 2026-11-13）
                $groupDate = $groupFormat === 'Y-m'
                    ? \Carbon\Carbon::createFromFormat('Y-m', $groupKey)
                    : \Carbon\Carbon::createFromFormat('Y-m-d', $groupKey);

                $isYearGroup = $dateMode === 'year';
            @endphp
            <div class="space-y-3">
                {{-- 日期標頭 --}}
                <div class="text-xs font-bold opacity-70 tracking-wider flex items-center gap-2 px-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-teal-500/70"></span>
                    @if($isYearGroup)
                        {{-- year 模式：2026 年 11 月 --}}
                        <span>{{ $groupDate->format('Y 年 m 月') }}</span>
                        <span class="text-[10px] font-normal opacity-50 ml-1">({{ count($dayTransactions) }} 筆)</span>
                    @else
                        {{-- day/month 模式：2026-11-13 週四 --}}
                        <span>{{ $groupDate->format('Y-m-d') }}</span>
                        <span class="opacity-70">週{{ ['日','一','二','三','四','五','六'][$groupDate->dayOfWeek] }}</span>
                        <span class="text-[10px] font-normal opacity-50 ml-1">({{ count($dayTransactions) }} 筆)</span>
                    @endif
                </div>

                {{-- 當天（或當月）交易卡片群組 --}}
                <div class="bg-base-100 rounded-2xl border border-base-200 shadow-sm divide-y divide-base-200/60 overflow-hidden">
                    @foreach($dayTransactions as $tx)
                        @php
                            $acc = $tx->fromAccount ?? $tx->toAccount;
                            $typeConfig = config("business.account_types.{$acc?->type}") ?? config("business.account_types.cash");
                            $typeTheme = $typeConfig['theme'] ?? 'orange';

                            $currencyCode = $acc?->currency ?? 'TWD';
                            $currencySymbol = $currencies[$currencyCode]['symbol'] ?? 'NT$';

                            $isIncome = $tx->type === 'income';
                            $isExpense = $tx->type === 'expense';
                            $isTransfer = $tx->type === 'transfer';

                            if ($isTransfer) {
                                $iconColor = 'text-tx-transfer';
                                $bgColor = 'bg-tx-transfer/10';
                                $amountClass = 'text-tx-transfer';
                                $amountPrefix = '↕';
                                $iconName = 'o-arrow-path';

                                $fromName = $tx->fromAccount->name ?? '?';
                                $toName = $tx->toAccount->name ?? '?';
                                $displayTitle = $fromName . ' → ' . $toName;
                            } elseif ($tx->category) {
                                $displayTitle = $tx->category->name;
                                $iconName = $tx->category->icon ?? 'o-hashtag';

                                if ($tx->category->type === 'expense') {
                                    $iconColor = 'text-tx-expense';
                                    $bgColor = 'bg-tx-expense/10';
                                    $amountClass = 'text-tx-expense';
                                    $amountPrefix = '-';
                                } else {
                                    $iconColor = 'text-tx-income';
                                    $bgColor = 'bg-tx-income/10';
                                    $amountClass = 'text-tx-income';
                                    $amountPrefix = '+';
                                }
                            } else {
                                if ($isExpense) {
                                    $iconColor = 'text-tx-expense';
                                    $bgColor = 'bg-tx-expense/10';
                                    $amountClass = 'text-tx-expense';
                                    $amountPrefix = '-';
                                    $iconName = 'o-credit-card';
                                } elseif ($isIncome) {
                                    $iconColor = 'text-tx-income';
                                    $bgColor = 'bg-tx-income/10';
                                    $amountClass = 'text-tx-income';
                                    $amountPrefix = '+';
                                    $iconName = 'o-wallet';
                                } else {
                                    $iconColor = 'opacity-50';
                                    $bgColor = 'bg-base-200';
                                    $amountClass = 'text-base-content';
                                    $amountPrefix = '';
                                    $iconName = 'o-question-mark-circle';
                                }
                                $displayTitle = $acc?->name ?? '未分類';
                            }

                            if (!str_starts_with($iconName, 'heroicon')) {
                                $iconName = 'heroicon-o-' . ltrim($iconName, 'o-');
                            }

                            $shouldShowAccount = !$isTransfer && $acc;
                        @endphp

                        <div class="clickable-card card-{{ $typeTheme }} relative flex items-center py-3 px-4 transition-all duration-150 cursor-pointer group hover:bg-base-200/50 min-w-0"
                             wire:click="$dispatch('open-transaction-modal', { transactionId: {{ $tx->id }} })">
                            <span class="account-left-bar absolute left-0 top-1 bottom-1 w-1 rounded-r-full z-10"></span>

                            <div class="rounded-xl p-2.5 flex-shrink-0 {{ $bgColor }}">
                                <x-dynamic-component :component="$iconName" class="w-5 h-5 {{ $iconColor }}" />
                            </div>

                            <div class="flex-1 min-w-0 ml-3 md:ml-4">
                                <div class="flex items-center gap-2">
                                    <div class="flex items-center gap-2 min-w-0 flex-1">
                                        <span class="text-base font-semibold text-base-content {{ $isTransfer ? 'truncate min-w-0' : 'flex-shrink-0' }}"
                                              title="{{ $displayTitle }}">
                                            {{ $displayTitle }}
                                        </span>

                                        @if($shouldShowAccount)
                                            <span class="text-sm opacity-60 font-normal truncate min-w-0 flex-1">
                                                {{ $acc->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <span class="font-mono font-bold text-base {{ $amountClass }} flex-shrink-0">
                                        <span class="font-normal opacity-50 text-sm">{{ $currencySymbol }}</span>
                                        {{ $amountPrefix }}{{ number_format((float)$tx->amount, 2) }}
                                    </span>
                                </div>
                                <div class="mt-0.5">
                                    <span class="text-sm opacity-60 block truncate min-w-0 {{ $tx->memo ? '' : 'italic' }}">
                                        {{ $tx->memo ?: '無備註' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
		@empty
			<div class="bg-base-100 rounded-2xl p-10 sm:p-14 border border-dashed border-base-200 text-center">
				<x-heroicon-o-document-magnifying-glass class="w-10 h-10 mx-auto mb-3 text-base-content/30" />

				<p class="font-medium text-base text-base-content/80">
					{{ $dateDisplay }} 沒有符合篩選條件的紀錄
				</p>

				@if($searchCategoryId || $searchType || $searchAccountId || $searchCurrency || $search !== '')
					<div class="mt-4 inline-block text-left text-xs text-base-content/60 bg-base-200/50 rounded-xl px-4 py-3 border border-base-200">
						<p class="font-semibold mb-1.5 text-base-content/70">目前有套用篩選條件，請確認：</p>
						<ul class="space-y-1 list-disc list-inside marker:text-base-content/40">
							<li>「收支性質」與「收支分類」是否衝突（例如選了收入性質卻選支出分類）。</li>
							<li>貨幣與帳戶幣別是否相符（例如選了人民幣又選了新台幣帳戶）。</li>
							<li>也可能在當前的時間粒度內本來就沒有交易。</li>
						</ul>
					</div>

					<div class="mt-4">
						<x-button label="清除所有篩選" icon="o-x-mark"
								  class="btn-sm btn-neutral song-interactive"
								  wire:click="clearAllFilters" />
					</div>
				@else
					<p class="text-xs text-base-content/50 mt-1">
						試試調整篩選條件或切換其他{{ $dateMode === 'year' ? '年份' : ($dateMode === 'day' ? '日期' : '月份') }}
					</p>
				@endif
			</div>
		@endforelse
    </div>

    {{-- 底部統計資訊 --}}
    @if($transactionCount > 0)
        <div class="mt-6 pt-4 border-t border-base-200 flex justify-between items-center text-xs opacity-50 pb-10">
            <span>共 {{ $transactionCount }} 筆交易</span>
            <span>{{ $dateDisplay }}</span>
        </div>
    @endif
</div>