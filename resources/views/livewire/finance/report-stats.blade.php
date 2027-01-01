{{-- resources/views/livewire/finance/report-stats.blade.php --}}
<div class="p-4 md:p-6 max-w-7xl mx-auto space-y-6 text-base-content animate-fadeIn"
     x-data="{ filterDrawer: false }">
    
    {{-- ============================================================ --}}
    {{-- 手機端頂部佈局 --}}
    {{-- ============================================================ --}}
    @php
        $primaryTabs = [
            ['key' => 'category', 'label' => '類別', 'icon' => 'heroicon-m-chart-pie', 'isAsset' => false],
            ['key' => 'trend',    'label' => '收支', 'icon' => 'heroicon-m-chart-bar', 'isAsset' => false],
            ['key' => 'account',  'label' => '賬戶', 'icon' => 'heroicon-m-wallet', 'isAsset' => false],
            ['key' => 'asset',    'label' => '總資產', 'icon' => 'heroicon-m-building-library', 'isAsset' => true],
        ];
    @endphp

    <div class="block md:hidden space-y-3 pb-3 border-b border-base-300/60">
        {{-- 上方：左邊 2/3 (4個分頁 2x2) + 右邊 1/3 (篩選按鈕) --}}
        <div class="grid grid-cols-3 gap-2 items-stretch">
            <div class="col-span-2 grid grid-cols-2 gap-1.5 p-1 rounded-xl bg-base-200/80 border border-base-300/70 backdrop-blur-md shadow-sm">
                @foreach($primaryTabs as $tab)
                    @php
                        $isActive = $tab['isAsset']
                            ? $showAssetTrend
                            : ($tab1 === $tab['key'] && !$showAssetTrend);
                        $activeClass = $tab['isAsset']
                            ? 'bg-stone-800 text-stone-50 shadow-sm dark:bg-stone-200 dark:text-stone-900 font-bold'
                            : 'bg-base-100 text-base-content shadow-sm font-bold';
                    @endphp
                    <button class="px-2.5 py-2 rounded-lg text-xs transition-all duration-200 flex items-center justify-center gap-1 whitespace-nowrap song-interactive {{ $isActive ? $activeClass : 'text-base-content/60 hover:text-base-content font-medium' }}"
                            wire:click="$set('tab1', '{{ $tab['key'] }}')">
                        <x-dynamic-component :component="$tab['icon']" class="w-3.5 h-3.5 shrink-0" />
                        <span>{{ $tab['label'] }}</span>
                    </button>
                @endforeach
            </div>
            <div class="col-span-1 flex">
                <button @click="filterDrawer = !filterDrawer" 
                        class="w-full btn btn-purple h-full min-h-[44px] px-2 rounded-xl flex flex-col items-center justify-center gap-1 shrink-0 song-interactive shadow-sm">
                    <x-heroicon-m-adjustments-horizontal class="w-4 h-4" />
                    <span class="text-[11px] font-bold tracking-wide">篩選</span>
                </button>
            </div>
        </div>
		
		{{-- 手機端狀態條：由 filterGroups 的 active 選項推導 --}}
		<div class="flex items-center gap-2 px-1 text-xs flex-wrap">
			
			{{-- 總資產分頁：currency 群組不存在，獨立顯示本位幣 --}}
			@if($showAssetTrend)
				<span class="px-2 py-1 rounded-md bg-primary/10 text-primary font-mono text-[11px]">
					{{ $baseCurrency->code ?? 'TWD' }} 本位幣
				</span>
			@endif
			
			@foreach($this->visibleFilterGroups as $group)
				@php $active = $group['active_option'] ?? null; @endphp
				@continue(!$active)

				@switch($group['key'])
					{{-- 支出 / 收入 / 結餘 --}}
					@case('direction')
						<span class="inline-flex items-center gap-1 px-2 py-1 rounded-md
							{{ $active['value'] === 'expense' ? 'bg-tx-expense/10 text-tx-expense' :
+							   ($active['value'] === 'income' ? 'bg-tx-income/10 text-tx-income' : 'bg-base-200 text-base-content/70') }}">
							<span class="w-1.5 h-1.5 rounded-full
								{{ $active['value'] === 'expense' ? 'bg-tx-expense/10 text-tx-expense' :
+							   ($active['value'] === 'income' ? 'bg-tx-income/10 text-tx-income' : 'bg-base-200 text-base-content/70') }}">
							{{ $active['label'] }}
						</span>
						@break

					{{-- 時間粒度 --}}
					@case('granularity')
						<span class="px-2 py-1 rounded-md bg-base-200 text-base-content/70">
							按{{ $active['label'] }}
						</span>
						@break

					{{-- 賬戶模式 --}}
					@case('accountView')
						<span class="px-2 py-1 rounded-md bg-base-200 text-base-content/70">
							{{ $active['label'] }}
						</span>
						@break

					{{-- 幣別 --}}
					@case('currency')
						@if($showAssetTrend)
							<span class="px-2 py-1 rounded-md bg-primary/10 text-primary font-mono text-[11px]">
								{{ $baseCurrency->code ?? 'TWD' }} 本位幣
							</span>
						@elseif($currencyFilter === 'all')
							<span class="px-2 py-1 rounded-md bg-base-200 text-base-content/60 font-mono text-[11px]">
								🌐 全部合併
							</span>
						@else
							<span class="px-2 py-1 rounded-md bg-base-200 text-base-content/70 font-mono text-[11px]">
								{{ $currencyFilter }}
							</span>
						@endif
						@break

					{{-- 總資產月/日 --}}
					@case('assetTab')
						<span class="px-2 py-1 rounded-md bg-base-200 text-base-content/70">
							{{ $active['label'] }}
						</span>
						@break
				@endswitch
			@endforeach

			<button @click="filterDrawer = true"
					class="ml-auto text-base-content/40 hover:text-base-content/70">
				<x-heroicon-m-chevron-down class="w-3.5 h-3.5" />
			</button>
		</div>

        {{-- 下方：日期導覽獨占一列 w-full --}}
        <div class="w-full">
            <x-date-nav 
                model="currentDate" 
                :type="$dateMode"
                :display="$displayDate" 
                :isCurrent="$isCurrent" 
                :disableNext="$isCurrent"
            />
        </div>
    </div>

    {{-- ============================================================ --}}
    {{-- 電腦端頂部佈局 --}}
    {{-- ============================================================ --}}
    <div class="hidden md:flex flex-col lg:flex-row lg:items-center lg:justify-between border-b border-base-300/60 pb-5">
        <div class="flex p-1.5 rounded-xl bg-base-200/80 border border-base-300/70 backdrop-blur-md shadow-sm overflow-x-auto">
            @foreach($primaryTabs as $tab)
                @php
                    $isActive = $tab['isAsset']
                        ? $showAssetTrend
                        : ($tab1 === $tab['key'] && !$showAssetTrend);
                    $activeClass = $tab['isAsset']
                        ? 'bg-stone-800 text-stone-50 shadow-sm dark:bg-stone-200 dark:text-stone-900 font-bold'
                        : 'bg-base-100 text-base-content shadow-sm font-bold';
                @endphp
                <button class="px-4 py-2 rounded-lg text-sm transition-all duration-200 flex items-center gap-1.5 whitespace-nowrap song-interactive {{ $isActive ? $activeClass : 'text-base-content/60 hover:text-base-content font-medium' }}"
                        wire:click="$set('tab1', '{{ $tab['key'] }}')">
                    <x-dynamic-component :component="$tab['icon']" class="w-4 h-4 shrink-0" />
                    <span>{{ $tab['label'] }}</span>
                </button>
            @endforeach
        </div>
        <div class="flex items-center justify-end gap-2">
            <x-date-nav 
                model="currentDate" 
                :type="$dateMode"
                :display="$displayDate" 
                :isCurrent="$isCurrent" 
                :disableNext="$isCurrent"
            />
        </div>
    </div>

    {{-- ============================================================ --}}
	{{-- 電腦端專屬過濾工具列 --}}
	{{-- ============================================================ --}}
	<div class="hidden md:flex flex-wrap items-center gap-3 bg-base-200/50 p-3.5 rounded-2xl border border-base-300 shadow-sm backdrop-blur-sm">
		@foreach($this->filterGroups as $group)
			@if($group['visible'])
				<div class="flex items-center gap-2">
					<span class="text-xs font-bold text-base-content/70 tracking-wider mr-1">
						{{ $group['label'] }}：
					</span>
					<div class="join border border-base-300 rounded-lg overflow-hidden shadow-sm">
						@foreach($group['options'] as $opt)
							<x-filter-option
								:opt="$opt"
								:wire-set="$group['wireSet']"
								context="desktop" />
						@endforeach
					</div>
				</div>
			@endif
		@endforeach
	</div>

	{{-- ============================================================ --}}
	{{-- 手機專屬抽屜（獨立 fixed 層，不與主內容嵌套） --}}
	{{-- ============================================================ --}}
	<div x-show="filterDrawer"
		 style="display: none;"
		 class="fixed inset-0 z-50 lg:hidden"
		 role="dialog" aria-modal="true">

		{{-- 遮罩 --}}
		<div x-show="filterDrawer"
			 x-transition.opacity.duration.200ms
			 @click="filterDrawer = false"
			 class="absolute inset-0 bg-black/50 backdrop-blur-sm"></div>

		{{-- 面板：固定右側，top 避開 header --}}
		<div x-show="filterDrawer"
			 x-transition:enter="transform transition ease-in-out duration-300"
			 x-transition:enter-start="translate-x-full"
			 x-transition:enter-end="translate-x-0"
			 x-transition:leave="transform transition ease-in-out duration-300"
			 x-transition:leave-start="translate-x-0"
			 x-transition:leave-end="translate-x-full"
			 class="fixed top-20 bottom-0 right-0 w-3/4 max-w-sm
					bg-base-100 border-l border-base-300 shadow-2xl
					flex flex-col rounded-tl-2xl">

			{{-- 標題列 --}}
			<div class="flex items-center justify-between p-4 border-b border-base-300 flex-shrink-0">
				<h3 class="font-serif font-bold text-base text-base-content">報表檢視與篩選設定</h3>
				<button @click="filterDrawer = false" class="btn btn-sm btn-ghost btn-square song-interactive">✕</button>
			</div>

			{{-- 內容 --}}
			<div class="flex-1 overflow-y-auto p-4">
				@foreach($this->filterGroups as $group)
					@if($group['visible'])
						<div class="space-y-2 mb-4">
							<label class="text-xs font-bold text-base-content/60 tracking-wider">
								{{ $group['label'] }}
							</label>

							@php
								$cols = match($group['layout']) {
									'grid-2' => 'grid-cols-2',
									'grid-3' => 'grid-cols-3',
									default  => 'grid-cols-2',
								};
							@endphp

							<div class="grid {{ $cols }} gap-2">
								@foreach($group['options'] as $opt)
									@php
										$toneClass = $opt['active']
											? match($opt['tone'] ?? null) {
												'error'   => 'bg-rose-500/20 text-rose-800 dark:text-rose-300 border-rose-500/30',
												'success' => 'bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border-emerald-500/30',
												default   => 'bg-stone-800 text-stone-50 border-stone-800 dark:bg-stone-200 dark:text-stone-900',
											  }
											: 'bg-base-100 border-base-300 text-base-content';
									@endphp
									<button
										class="p-2.5 rounded-xl text-xs font-bold border text-center transition-all song-interactive {{ $toneClass }}"
										wire:click="$set('{{ $group['wireSet'] }}', '{{ $opt['value'] }}')">
										{{ $opt['label'] }}
									</button>
								@endforeach
							</div>
						</div>
						<div class="border-t border-base-300/60 mb-4"></div>
					@endif
				@endforeach

				<div class="modal-action border-base-300 p-4">
					<button @click="filterDrawer = false"
							class="w-full btn btn-dark py-2.5 rounded-xl font-bold song-interactive">
						確認並套用
					</button>
				</div>
			</div>
		</div>
	</div>

    {{-- ============================================================ --}}
    {{-- 主內容區 --}}
    {{-- ============================================================ --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        
        {{-- 圖表容器（含局部 loading 遮罩） --}}
        <div x-data="{ chartRendering: false }"
             x-on:chart-rendering-start.window="chartRendering = true"
             x-on:chart-rendering-end.window="chartRendering = false"
             class="lg:col-span-5 bg-base-100 border border-base-300/80 p-5 rounded-2xl backdrop-blur-md shadow-sm flex flex-col justify-center items-center relative min-h-[350px] transition-all duration-300">

            {{-- 後端重算期間：wire:loading 遮罩 --}}
            <div wire:loading.flex
                 wire:target="tab1, tab2, tab3, assetTab, currencyFilter, currentDate"
                 class="absolute inset-0 z-20 items-center justify-center bg-base-100/70 backdrop-blur-[2px] rounded-2xl">
                <div class="flex flex-col items-center gap-2">
                    <span class="loading loading-spinner loading-md text-base-content/70"></span>
                    <span class="text-xs font-medium text-base-content/60">資料計算中...</span>
                </div>
            </div>

            {{-- 前端重繪期間：chartRendering 遮罩（與上者接力） --}}
            <div x-show="chartRendering"
                 x-transition.opacity.duration.150ms
                 class="absolute inset-0 z-20 flex items-center justify-center bg-base-100/70 backdrop-blur-[2px] rounded-2xl">
                <div class="flex flex-col items-center gap-2">
                    <span class="loading loading-spinner loading-md text-base-content/70"></span>
                    <span class="text-xs font-medium text-base-content/60">圖表繪製中...</span>
                </div>
            </div>

            @if($tab1 === 'account' && $tab2 === 'trend')
                {{-- small multiples：固定高度，JS 會複用 canvas --}}
                <div id="smallMultiplesContainer"
                     class="w-full grid grid-cols-1 gap-3 relative z-10"
                     style="max-height: 520px; overflow-y: auto;"></div>
            @else
				@if($showAssetTrend)
					{{-- 總資產合併圖：比照分幣別卡片結構（卡片標頭 + 橫向圖表） --}}
					<div class="w-full relative z-10">
						<div class="flex justify-between items-center mb-2">
							<span class="text-[13px] font-bold text-base-content/80 flex items-center gap-1.5">
								<span class="inline-block w-2 h-2 rounded-full bg-base-content/60"></span>
								<span>總資產</span>
							</span>
							<span class="flex items-center gap-1.5 text-[10px] text-base-content/40 font-mono">
								@if($currencyFilter === 'all')
									<span class="text-[9px] text-base-content/30">佔比依當前匯率估算</span>
								@endif
								<span>{{ $currencyFilter === 'all' ? ($baseCurrency->code ?? 'TWD') : $currencyFilter }}</span>
							</span>
						</div>
						<div style="height: 150px; position: relative;">
							<canvas id="financeChart"></canvas>
						</div>
					</div>
				@else
					<div class="w-full max-w-[320px] relative z-10 aspect-square">
						<canvas id="financeChart" style="width: 100%;"></canvas>
						@if($tab1 === 'category' && !$showAssetTrend)
							<div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none mt-4">
								<span class="text-xs text-base-content/50 font-bold tracking-widest">總額</span>
								<span class="text-lg font-black text-base-content font-mono" id="chartCenterTotal">{{ $this->categoryData['total'] ?? '0.00' }}</span>
							</div>
						@endif
						@if($tab1 === 'account' && $tab2 === 'composition')
							<div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none mt-4">
								<span class="text-xs text-base-content/50 font-bold tracking-widest">總資產</span>
								<span class="text-lg font-black text-base-content font-mono" id="chartCenterTotal">
									{{ $accountCompositionData['total'] ?? '0.00' }}
								</span>
							</div>
						@endif
					</div>
				@endif
			@endif
        </div>

		{{-- ============================================================ --}}
		{{-- 分幣別原幣年資產趨勢（Small Multiples，僅合併模式） --}}
		{{-- ============================================================ --}}
		@if($showAssetTrend && $currencyFilter === 'all')
			<div class="lg:col-span-12 bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm p-4 relative">
				<div class="flex items-center justify-between mb-3">
					<h3 class="font-bold text-xs tracking-widest text-base-content/70">
						📊 各幣別原幣月資產趨勢
					</h3>
				</div>

				{{-- 局部 loading 遮罩 --}}
				<div wire:loading.flex
					 wire:target="currentDate, assetTab, currencyFilter"
					 class="absolute inset-0 z-20 items-center justify-center bg-base-100/70 backdrop-blur-[2px] rounded-2xl">
					<div class="flex flex-col items-center gap-2">
						<span class="loading loading-spinner loading-md text-base-content/70"></span>
						<span class="text-xs font-medium text-base-content/60">資料計算中...</span>
					</div>
				</div>

				<div id="currencySmallMultiplesContainer"
					 class="grid grid-cols-1 gap-3"
					 style="min-height: 120px;">
					{{-- JS 動態插入卡片 --}}
				</div>
			</div>
		@endif

		{{--
			交易效應 vs 匯率效應分解
			期間變動 = 期末總資產（本位幣） - 期初總資產（本位幣）
			交易貢獻 = 期間內實際收入總額 - 期間內實際支出總額（皆換算為本位幣）
			匯率重估 = 期間變動 - 交易貢獻
					（即扣除真實現金流後的剩餘資產差異，反映外幣匯率波動影響）
		--}}
		@if($showAssetTrend && $effectBreakdown)
			<div class="grid grid-cols-1 md:grid-cols-3 gap-3">
				@php
					$effects = [						
						['label' => '📆 期間變動',     'raw' => $effectBreakdown['total_change_raw'],       'display' => $effectBreakdown['total_change']],						
						['label' => '💼 交易貢獻', 'raw' => $effectBreakdown['transaction_effect_raw'], 'display' => $effectBreakdown['transaction_effect']],					
						['label' => '💱 匯率重估', 'raw' => $effectBreakdown['fx_effect_raw'],          'display' => $effectBreakdown['fx_effect']],
					];
				@endphp
				@foreach($effects as $effect)
					<div class="bg-base-100 border border-base-300/70 p-4 rounded-2xl shadow-sm">
						<div class="text-xs font-bold text-base-content/50 tracking-widest mb-1">{{ $effect['label'] }}</div>
						<div class="text-lg font-black font-mono {{ $effect['raw'] < 0 ? 'text-error' : 'text-base-content' }}">
							{{ $effect['display'] }}
						</div>
					</div>
				@endforeach
			</div>
		@endif

        {{-- 明細表格區 --}}
        <div class="lg:col-span-7 space-y-4">
            
            @if($tab1 === 'account')
                @if($tab2 === 'composition')
                    <div class="bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm overflow-hidden">
                        <div class="p-4 bg-base-200/60 border-b border-base-300/60 font-bold text-xs tracking-widest text-base-content/70 flex justify-between items-center">
                            <span>💼 賬戶佔比明細</span>
                            <span class="text-[10px] font-normal text-base-content/50">
                                快照日：{{ $accountCompositionData['snapshot_date'] ?? '—' }}
                            </span>
                        </div>
                        <div class="hidden md:block overflow-x-auto">
                            <table class="table w-full text-sm">
                                <thead>
                                    <tr class="border-b border-base-300/60 text-base-content/50">
                                        <th class="bg-transparent font-bold">賬戶</th>
                                        <th class="bg-transparent text-right font-bold">餘額</th>
                                        <th class="bg-transparent text-right font-bold">佔比</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-base-200">
                                    @forelse($accountCompositionData['list'] as $item)
                                        <tr class="hover:bg-base-200/50 transition-colors border-0">
                                            <td class="font-bold text-base-content bg-transparent">
                                                {{ $item['name'] }}
                                                @if(!empty($item['children']))
                                                    <div class="text-[10px] text-base-content/50 font-normal mt-0.5">
                                                        {{ collect($item['children'])->pluck('name')->join('、') }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-right font-mono font-bold text-base-content bg-transparent">{{ $item['amount_display'] }}</td>
                                            <td class="text-right font-mono text-base-content/60 bg-transparent">{{ $item['percentage'] }}%</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center py-8 text-base-content/40 bg-transparent">暫無賬戶數據</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        <div class="block md:hidden divide-y divide-base-200">
                            @forelse($accountCompositionData['list'] as $item)
                                <div class="p-4 flex justify-between items-center">
                                    <div>
                                        <div class="font-bold text-base-content text-sm">{{ $item['name'] }}</div>
                                        <div class="text-xs text-base-content/60 mt-0.5">佔比 {{ $item['percentage'] }}%</div>
                                    </div>
                                    <div class="font-mono font-extrabold text-md text-base-content">{{ $item['amount_display'] }}</div>
                                </div>
                            @empty
                                <div class="p-8 text-center text-sm text-base-content/40">暫無賬戶數據</div>
                            @endforelse
                        </div>
                    </div>
                @else
                    <div class="bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm overflow-hidden">
                        <div class="p-4 bg-base-200/60 border-b border-base-300/60 font-bold text-xs tracking-widest text-base-content/70 flex justify-between items-center">
                            <span>📈 各賬戶餘額明細</span>
                            <span class="text-[10px] font-normal text-base-content/50">
                                {{ $selectedYear }} 年 @if($tab3 === 'day') {{ $selectedMonth }} 月 @endif
                            </span>
                        </div>
                        <div class="hidden md:block overflow-x-auto max-h-[400px] overflow-y-auto">
                            <table class="table table-pin-rows w-full text-sm">
                                <thead>
                                    <tr class="border-b border-base-300/60 text-base-content/50">
                                        <th class="bg-base-100 font-bold">賬戶</th>
                                        <th class="bg-base-100 text-right font-bold">期末餘額</th>
                                        <th class="bg-base-100 text-right font-bold">變動</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-base-200">
                                    @foreach($accountTrendData['series'] as $s)
                                        @php
                                            $first = $s['values'][0] ?? 0;
                                            $last = !empty($s['values']) ? end($s['values']) : 0;
                                            $change = $last - $first;
                                            $changeClass = $change > 0 ? 'text-success' : ($change < 0 ? 'text-error' : 'text-base-content/40');
                                            $changeSymbol = $change > 0 ? '↑' : ($change < 0 ? '↓' : '—');
                                        @endphp
                                        <tr class="hover:bg-base-200/50 transition-colors border-0">
                                            <td class="font-medium text-base-content/80 bg-transparent">
                                                <span class="inline-flex items-center gap-2">
                                                    <span class="inline-block w-2 h-2 rounded-full" style="background: {{ $s['color'] }}"></span>
                                                    {{ $s['name'] }}
                                                </span>
                                            </td>
                                            <td class="text-right font-mono font-bold text-base-content bg-transparent">
                                                {{ $accountTrendData['symbol'] }}{{ number_format($last, 2) }}
                                            </td>
                                            <td class="text-right font-mono text-sm {{ $changeClass }} bg-transparent">
                                                @if($change != 0)
                                                    {{ $changeSymbol }} {{ $accountTrendData['symbol'] }}{{ number_format(abs($change), 2) }}
                                                @else
                                                    —
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="block md:hidden divide-y divide-base-200 max-h-[400px] overflow-y-auto">
                            @foreach($accountTrendData['series'] as $s)
                                @php
                                    $first = $s['values'][0] ?? 0;
                                    $last = !empty($s['values']) ? end($s['values']) : 0;
                                    $change = $last - $first;
                                    $changeClass = $change > 0 ? 'text-success' : ($change < 0 ? 'text-error' : 'text-base-content/40');
                                    $changeSymbol = $change > 0 ? '↑' : ($change < 0 ? '↓' : '—');
                                @endphp
                                <div class="p-3.5 flex justify-between items-center">
                                    <div>
                                        <div class="text-sm font-medium text-base-content/80 flex items-center gap-2">
                                            <span class="inline-block w-2 h-2 rounded-full" style="background: {{ $s['color'] }}"></span>
                                            {{ $s['name'] }}
                                        </div>
                                        @if($change != 0)
                                            <span class="text-xs ml-4 {{ $changeClass }}">{{ $changeSymbol }} {{ number_format(abs($change), 2) }}</span>
                                        @endif
                                    </div>
                                    <span class="font-mono font-bold text-sm text-base-content">
                                        {{ $accountTrendData['symbol'] }}{{ number_format($last, 2) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

            @elseif($showAssetTrend)
                {{-- 總資產趨勢列表 --}}
                <div class="bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm overflow-hidden">
                    <div class="p-4 bg-base-200/60 border-b border-base-300/60 font-bold text-xs tracking-widest text-base-content/70 flex justify-between items-center">
                        <span>📈 總資產趨勢明細</span>
                        <span class="text-[10px] font-normal text-base-content/50">
                            {{ $selectedYear }} 年 @if($assetTab === 'day') {{ $selectedMonth }} 月 @endif
                        </span>
                    </div>
                    
                    @php
                        $assetTable = [];
                        $assetSymbol = $baseCurrency->symbol ?? 'NT$';
                        if (isset($this->assetTrendData['mode']) && $this->assetTrendData['mode'] === 'multi') {
                            $assetTable = $this->assetTrendData['table'] ?? [];
                            $assetSymbol = $this->assetTrendData['symbol'] ?? 'NT$';
                        } elseif (is_iterable($this->assetTrendData)) {
                            $assetTable = collect($this->assetTrendData)->map(fn($item) => [
                                'label' => $item['label'] ?? '',
                                'amount' => $item['amount'] ?? 0,
                                'amount_display' => ($item['symbol'] ?? 'NT$') . number_format($item['amount'] ?? 0, 0),
                                'symbol' => $item['symbol'] ?? 'NT$',
                            ])->all();
                        }
                    @endphp

                    <div class="hidden md:block overflow-x-auto max-h-[400px] overflow-y-auto">
                        <table class="table table-pin-rows w-full text-sm">
                            <thead>
                                <tr class="border-b border-base-300/60 text-base-content/50">
                                    <th class="bg-base-100 font-bold">時間</th>
                                    <th class="bg-base-100 text-right font-bold">總資產</th>
                                    <th class="bg-base-100 text-right font-bold">變動</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-base-200">
                                @php $prevAmount = null; @endphp
                                @forelse($assetTable as $item)
                                    @php
                                        $currentAmount = $item['amount'] ?? 0;
                                        $change = $prevAmount !== null ? $currentAmount - $prevAmount : 0;
                                        $changeClass = $change > 0 ? 'text-success' : ($change < 0 ? 'text-error' : 'text-base-content/40');
                                        $changeSymbol = $change > 0 ? '↑' : ($change < 0 ? '↓' : '—');
                                        $prevAmount = $currentAmount;
                                    @endphp
                                    <tr class="hover:bg-base-200/50 transition-colors border-0">
                                        <td class="font-medium text-base-content/80 bg-transparent">{{ $item['label'] ?? '' }}</td>
                                        <td class="text-right font-mono font-bold text-primary bg-transparent">{{ $item['amount_display'] ?? '0.00' }}</td>
                                        <td class="text-right font-mono text-sm {{ $changeClass }} bg-transparent">
                                            @if($change != 0)
                                                {{ $changeSymbol }} {{ $assetSymbol }}{{ number_format(abs($change), 0) }}
                                            @else
                                                —
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-8 text-base-content/40 bg-transparent">暫無總資產趨勢數據</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="block md:hidden divide-y divide-base-200 max-h-[400px] overflow-y-auto">
                        @php $prevAmount = null; @endphp
                        @forelse($assetTable as $item)
                            @php
                                $currentAmount = $item['amount'] ?? 0;
                                $change = $prevAmount !== null ? $currentAmount - $prevAmount : 0;
                                $changeClass = $change > 0 ? 'text-success' : ($change < 0 ? 'text-error' : 'text-base-content/40');
                                $changeSymbol = $change > 0 ? '↑' : ($change < 0 ? '↓' : '—');
                                $prevAmount = $currentAmount;
                            @endphp
                            <div class="p-3.5 flex justify-between items-center bg-transparent">
                                <div>
                                    <span class="text-sm font-medium text-base-content/80">{{ $item['label'] ?? '' }}</span>
                                    @if($change != 0)
                                        <span class="text-xs ml-2 {{ $changeClass }}">{{ $changeSymbol }} {{ $assetSymbol }}{{ number_format(abs($change), 0) }}</span>
                                    @endif
                                </div>
                                <span class="font-mono font-bold text-sm text-primary">{{ $item['amount_display'] ?? '0.00' }}</span>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-base-content/40">暫無總資產趨勢數據</div>
                        @endforelse
                    </div>
                </div>

            @elseif($tab1 === 'category')
                <div class="bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm overflow-hidden">
                    <div class="p-4 bg-base-200/60 border-b border-base-300/60 font-bold text-xs tracking-widest text-base-content/70 flex justify-between items-center">
                        <span>📋 分類數據明細 (點擊大類查看明細流水)</span>
                    </div>
                    <div class="hidden md:block overflow-x-auto">
                        <table class="table w-full text-sm">
                            <thead>
                                <tr class="border-b border-base-300/60 text-base-content/50">
                                    <th class="bg-transparent font-bold">
										{{ ['expense' => '支出', 'income' => '收入'][$tab2] ?? '' }}分類
									</th>
                                    <th class="bg-transparent text-right font-bold">總計金額</th>
                                    <th class="bg-transparent text-right font-bold">佔比</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-base-200">
                                @forelse($this->categoryData['list'] as $item)
                                    <tr class="clickable-card hover:bg-base-200/50 cursor-pointer transition-colors border-0"
                                        wire:click="openCategoryTransactions({{ $item['id'] }}, '{{ addslashes($item['name']) }}')">
                                        <td class="font-bold text-base-content bg-transparent flex items-center gap-2">
                                            <span>{{ $item['name'] }}</span>
                                            <x-heroicon-m-chevron-right class="w-4 h-4 text-base-content/40" />
                                        </td>
                                        <td class="text-right font-mono font-bold text-base-content bg-transparent">{{ $item['amount_display'] }}</td>
                                        <td class="text-right font-mono text-base-content/60 bg-transparent">{{ $item['percentage'] }}%</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="text-center py-8 text-base-content/40 bg-transparent">暫無相關財務交易數據</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="block md:hidden divide-y divide-base-200">
                        @forelse($this->categoryData['list'] as $item)
                            <div class="p-4 flex justify-between items-center bg-transparent hover:bg-base-200/50 active:bg-base-300 cursor-pointer transition-all"
                                 wire:click="openCategoryTransactions({{ $item['id'] }}, '{{ addslashes($item['name']) }}')">
                                <div>
                                    <div class="font-bold text-base-content text-sm flex items-center gap-1">
                                        {{ $item['name'] }}
                                        <x-heroicon-m-chevron-right class="w-3.5 h-3.5 text-base-content/40" />
                                    </div>
                                    <div class="text-xs text-base-content/60 mt-0.5">佔比 {{ $item['percentage'] }}%</div>
                                </div>
                                <div class="font-mono font-extrabold text-md text-base-content">{{ $item['amount_display'] }}</div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-base-content/40">暫無相關財務交易數據</div>
                        @endforelse
                    </div>
                </div>

            @else
                <div class="bg-base-100 border border-base-300/70 rounded-2xl backdrop-blur-md shadow-sm overflow-hidden">
                    <div class="p-4 bg-base-200/60 border-b border-base-300/60 font-bold text-xs tracking-widest text-base-content/70">
                        📅 週期趨勢明細 (時間 + 金額)
                    </div>
                    <div class="hidden md:block overflow-x-auto max-h-[400px] overflow-y-auto">
                        <table class="table table-pin-rows w-full text-sm">
                            <thead>
                                <tr class="border-b border-base-300/60 text-base-content/50">
                                    <th class="bg-base-100 font-bold">時間區間</th>
                                    <th class="bg-base-100 text-right font-bold">金額</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-base-200">
                                @foreach($this->trendData as $item)
                                    <tr class="hover:bg-base-200/50 transition-colors border-0">
                                        <td class="font-medium text-base-content/80 bg-transparent">{{ $item['label'] }}</td>
                                        <td class="text-right font-mono font-bold text-base-content bg-transparent">{{ $item['amount_display'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="block md:hidden divide-y divide-base-200 max-h-[400px] overflow-y-auto">
                        @foreach($this->trendData as $item)
                            <div class="p-3.5 flex justify-between items-center bg-transparent">
                                <span class="text-sm font-medium text-base-content/80">{{ $item['label'] }}</span>
                                <span class="font-mono font-bold text-sm text-base-content">{{ $item['amount_display'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- Chart.js 渲染（優化版：保留實例、關閉小圖動畫） --}}
{{-- ============================================================ --}}
@push('scripts')
<script>
document.addEventListener('livewire:init', function () {
    const getSongPalette = () => {
        const isDark = document.documentElement.getAttribute('data-theme') === 'dark';
        return {
            text: isDark ? '#E7E5E4' : '#292524',
            grid: isDark ? 'rgba(68, 64, 60, 0.25)' : 'rgba(231, 229, 228, 0.5)',
            pies: isDark
                ? ['#8fb4cf', '#b57a7a', '#5b8c7a', '#c29a63', '#8972a3', '#577180', '#415a44', '#555555']
                : ['#a2bddb', '#b57a7a', '#5b8c7a', '#d4af37', '#9b84b3', '#6a8a9a', '#739072', '#a8a29e'],
            primary: '#a2bddb',
            assetLine: '#818cf8',
        };
    };
	
	// 幣別主題色（business.currency_theme_map）→ hex
	const CURRENCY_THEME_HEX = {
		blue:   '#38bdf8',
		red:    '#f43f5e',
		green:  '#34d399',
		purple: '#8b5cf6',
		orange: '#fbbf24',
	};

	// 線條上的小點統一深灰
	const CURRENCY_POINT_COLOR = '#57534e';

    // ===== 狀態管理 =====
    let chartInstance = null;
    // key = account name，value = Chart 實例；用 Map 方便差異比對
    const smallMultiplesMap = new Map();
    let currentRenderMode = null; // 'single' | 'multi'

    const emitRenderingStart = () => window.dispatchEvent(new CustomEvent('chart-rendering-start'));
    const emitRenderingEnd   = () => window.dispatchEvent(new CustomEvent('chart-rendering-end'));

    // ===== 共用工具 =====
    function formatAxisTick(value, opts = {}) {
		const abs = Math.abs(value);

		// 存量圖表：以 M（百萬）為單位，保留 2 位小數以顯示波動
		// 例：6,450,000 → 6.45M；645,000 → 0.65M；< 1 萬則顯示完整數字
		if (opts.unit === 'wan') {   // 參數名沿用 'wan' 以減少呼叫端改動
			if (abs >= 1e6) return (value / 1e6).toFixed(2) + 'M';
			if (abs >= 1e4) return (value / 1e4).toFixed(1) + 'K';
			return value.toLocaleString();
		}

		// 流量圖表：維持 M/K
		if (abs >= 1e6) return (value / 1e6).toFixed(1) + 'M';
		if (abs >= 1e3) return (value / 1e3).toFixed(0) + 'K';
		return value;
	}

    function buildTooltipConfig(data, isPie) {
        return {
            backgroundColor: 'rgba(20, 18, 18, 0.9)',
            titleColor: '#FAF9F6',
            bodyColor: '#E7E5E4',
            borderColor: 'rgba(231, 229, 228, 0.1)',
            borderWidth: 1,
            callbacks: {
                label: function(context) {
                    const label = context.dataset.label || context.label || '';
                    const value = context.parsed.y ?? context.parsed.r ?? context.parsed;
                    if (isPie) {
                        const total = context.dataset.data.reduce((a, b) => a + b, 0);
                        const percentage = total > 0 ? ((value / total) * 100).toFixed(2) : 0;
                        return ` ${label}: ${data.symbol || ''}${value.toLocaleString()} (${percentage}%)`;
                    }
                    return ` ${label}: ${data.symbol || ''}${value.toLocaleString()}`;
                }
            }
        };
    }

    // ===== 單圖渲染（保留實例，只更新資料） =====
    function renderChart(data) {
        // 若從 multi 切回 single，先清掉 small multiples
        if (currentRenderMode === 'multi') {
            destroySmallMultiples();
            currentRenderMode = null;
        }

        const canvasEl = document.getElementById('financeChart');
        if (!canvasEl) return;

        const ctx = canvasEl.getContext('2d');
        const palette = getSongPalette();

        // 更新中心文字
        const centerTotalEl = document.getElementById('chartCenterTotal');
        if (centerTotalEl && data.centerText !== undefined && data.centerText !== null) {
            centerTotalEl.textContent = data.centerText;
        }

        // 無資料狀態
        if (!data.labels || data.labels.length === 0 || (!data.values && !data.series)) {
            if (chartInstance) chartInstance.destroy();
            chartInstance = new Chart(ctx, {
                type: 'doughnut',
                data: { labels: ['無數據'], datasets: [{ data: [1], backgroundColor: [palette.grid], borderWidth: 0 }] },
                options: { responsive: true, maintainAspectRatio: true, plugins: { legend: { display: false }, tooltip: { enabled: false } }, cutout: '75%' }
            });
            return;
        }

        const isPie = data.type === 'pie';
        const isLine = data.type === 'line';
        const chartType = isPie ? 'doughnut' : (data.type === 'bar' ? 'bar' : 'line');

        // 組 datasets
        let datasets;
        if (isLine) {
            datasets = [{
                data: data.values,
                backgroundColor: 'rgba(129, 140, 248, 0.1)',
                borderColor: '#818cf8',
                borderWidth: 2,
                fill: true,
                tension: 0.4,
                pointRadius: 3,
                pointBackgroundColor: '#818cf8',
            }];
        } else if (isPie) {
            datasets = [{
                data: data.values,
                backgroundColor: palette.pies,
                borderColor: document.documentElement.getAttribute('data-theme') === 'dark' ? '#141212' : '#FAF9F6',
                borderWidth: 1.5,
            }];
        } else {
            datasets = [{
                data: data.values,
                backgroundColor: data.color || palette.primary,
                borderRadius: 4,
            }];
        }

        // 若已有實例且「類型相同」，走 update 路徑（快很多）
        if (chartInstance && chartInstance.config.type === chartType) {
            chartInstance.data.labels = data.labels;
            chartInstance.data.datasets = datasets;
            if (isPie) {
                chartInstance.options.cutout = '75%';
                delete chartInstance.options.scales;
            } else {
                chartInstance.options.scales = buildScales(palette, {
                    isStock: data.isAssetTrend === true,
                    suggestedMin: data.suggestedMin,
                    suggestedMax: data.suggestedMax,
                });
            }

            chartInstance.update('none');
			
            // 重新量測容器與圖例，修正 maintainAspectRatio 下的高度失真
            requestAnimationFrame(() => chartInstance.resize());
            return;
        }

        // 否則重建（切換圖表類型時才重建）
        if (chartInstance) { chartInstance.destroy(); chartInstance = null; }

        const config = {
            type: chartType,
            data: { labels: data.labels, datasets },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                aspectRatio: isPie ? 1 : 1.5,
                animation: { duration: 200 },
                plugins: {
                    legend: {
                        display: isPie,
                        position: 'bottom',
                        labels: { boxWidth: 10, font: { size: 11 }, color: palette.text, padding: 12 }
                    },
                    tooltip: buildTooltipConfig(data, isPie)
                },
                cutout: isPie ? '75%' : undefined
            }
        };

        if (!isPie) {
            config.options.scales = buildScales(palette, {
                isStock: data.isAssetTrend === true,
                suggestedMin: data.suggestedMin,
                suggestedMax: data.suggestedMax,
            });
        }

		chartInstance = new Chart(ctx, config);
    }   // ← renderChart 結束
	
	/**
	 * 總資產合併單線圖（比照分幣別卡片配置）。
	 * 獨立於 renderChart，不影響 category / trend / account composition。
	 */
	function renderAssetLineChart(data) {
		const canvasEl = document.getElementById('financeChart');
		if (!canvasEl) return;

		const ctx = canvasEl.getContext('2d');
		const palette = getSongPalette();
		const isDark = document.documentElement.getAttribute('data-theme') === 'dark';

		// trend 語意色（合併圖無單一幣別，用 trend 色）
		const trendColor = data.trend === 'up'
			? (isDark ? '#7A9484' : '#5E7A6B')
			: (data.trend === 'down'
				? (isDark ? '#C0736F' : '#A64B4B')
				: palette.primary);

		// 無資料
		if (!data.labels || data.labels.length === 0 || !data.values) {
			if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
			chartInstance = new Chart(ctx, {
				type: 'line',
				data: { labels: [], datasets: [] },
				options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false }, tooltip: { enabled: false } } }
			});
			return;
		}

		const dataset = {
			data: data.values,
			borderColor: trendColor,
			backgroundColor: trendColor + '26',
			borderWidth: 2,
			fill: true,
			tension: 0.4,
			spanGaps: false,
			pointRadius: 2,
			pointBackgroundColor: CURRENCY_POINT_COLOR,
			pointBorderWidth: 0,
		};

		const options = {
			responsive: true,
			maintainAspectRatio: false,
			animation: false,
			interaction: { mode: 'index', intersect: false },
			plugins: {
				legend: { display: false },
				tooltip: {
					backgroundColor: 'rgba(20, 18, 18, 0.9)',
					titleColor: '#FAF9F6',
					bodyColor: '#E7E5E4',
					callbacks: {
						label: (ctx) => {
							const v = ctx.parsed.y;
							if (v === null) return ` ${data.unit || ''}—`;
							return ` ${data.unit || ''}${Number(v).toLocaleString()}`;
						}
					}
				}
			},
			scales: {
				y: {
					beginAtZero: false,
					grace: '10%',
					grid: { color: palette.grid },
					ticks: {
						color: palette.text + '60',
						font: { size: 9, family: 'mono' },
						maxTicksLimit: 4,
						callback: (v) => formatAxisTick(v, { unit: 'wan' }),
					},
					afterFit: (scale) => { scale.width = 44; },
				},
				x: {
					grid: { display: false },
					ticks: {
						color: palette.text + '60',
						font: { size: 9 },
						maxTicksLimit: 6,
					}
				}
			}
		};

		// 既有實例且類型相同 → update
		if (chartInstance && chartInstance.config.type === 'line') {
			chartInstance.data.labels = data.labels;
			chartInstance.data.datasets = [dataset];
			chartInstance.options = { ...chartInstance.options, ...options };
			chartInstance.update('none');
			requestAnimationFrame(() => {
				chartInstance.resize();
				drawAssetAnnotations(chartInstance, data.values, data.unit || '');
			});
			return;
		}

		// 重建
		if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
		chartInstance = new Chart(ctx, {
			type: 'line',
			data: { labels: data.labels, datasets: [dataset] },
			options
		});

		requestAnimationFrame(() => {
			drawAssetAnnotations(chartInstance, data.values, data.unit || '');
		});
	}

	/**
	 * 總資產合併圖的首末標註 + 期初虛線（比照分幣別圖）
	 */
	function drawAssetAnnotations(chart, values, symbol) {
		const canvas = chart.canvas;
		if (!canvas) return;
		const wrapper = canvas.parentElement;
		if (!wrapper) return;
		wrapper.style.position = 'relative';

		wrapper.querySelectorAll('.asset-annotation').forEach(el => el.remove());

		const meta = chart.getDatasetMeta(0);
		if (!meta || !meta.data) return;

		const firstIdx = values.findIndex(v => v !== null && v !== undefined);
		let lastIdx = -1;
		for (let i = values.length - 1; i >= 0; i--) {
			if (values[i] !== null && values[i] !== undefined) { lastIdx = i; break; }
		}
		if (firstIdx === -1) return;

		// 期初虛線
		const firstPoint = meta.data[firstIdx];
		if (firstPoint) {
			const line = document.createElement('div');
			line.className = 'asset-annotation absolute pointer-events-none';
			line.style.left = '0';
			line.style.right = '0';
			line.style.top = firstPoint.y + 'px';
			line.style.borderTop = '1px dashed rgba(120, 113, 108, 0.35)';
			wrapper.appendChild(line);
		}

		// 首末標註
		const idxs = [firstIdx];
		if (lastIdx !== -1 && lastIdx !== firstIdx) idxs.push(lastIdx);
		idxs.forEach((idx) => {
			const point = meta.data[idx];
			if (!point) return;
			const label = document.createElement('div');
			label.className = 'asset-annotation absolute pointer-events-none text-[9px] font-mono font-bold text-base-content/70';
			label.style.left = point.x + 'px';
			label.style.top = (point.y - 14) + 'px';
			label.style.transform = 'translateX(-50%)';
			label.textContent = symbol + Number(values[idx]).toLocaleString();
			wrapper.appendChild(label);
		});
	}

    // ★ 只保留這一個 buildScales（帶 opts 的新版）
    function buildScales(palette, opts = {}) {
        const isStock = opts.isStock === true;
        const y = {
            beginAtZero: false,
            grid: { color: palette.grid },
            ticks: {
                color: palette.text + '90',
                font: { size: 10, family: 'mono' },
                maxTicksLimit: isStock ? 8 : 6,
                callback: (v) => formatAxisTick(v, { unit: isStock ? 'wan' : null }),
            },
        };
        if (opts.suggestedMin !== undefined && opts.suggestedMin !== null) y.suggestedMin = opts.suggestedMin;
        if (opts.suggestedMax !== undefined && opts.suggestedMax !== null) y.suggestedMax = opts.suggestedMax;
        if (isStock) y.grace = '5%';

        return {
            y,
            x: {
                grid: { display: false },
                ticks: { color: palette.text + '90', font: { size: 10 }, maxTicksLimit: 15 },
            },
        };
    }

    // ===== Small Multiples 渲染（差異更新） =====
    function destroySmallMultiples() {
        smallMultiplesMap.forEach(c => c.destroy());
        smallMultiplesMap.clear();
        const container = document.getElementById('smallMultiplesContainer');
        if (container) container.innerHTML = '';
    }

    function renderSmallMultiples(data) {
        const container = document.getElementById('smallMultiplesContainer');
        if (!container) return;

        // 若從 single 切到 multi，先清掉主圖
        if (currentRenderMode === 'single') {
            if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
            currentRenderMode = null;
        }
        currentRenderMode = 'multi';

        const palette = getSongPalette();
        const symbol = data.symbol || '';
        const series = data.series || [];

        // 空資料
        if (series.length === 0) {
            destroySmallMultiples();
            container.innerHTML = `
                <div class="flex flex-col items-center justify-center py-16 text-base-content/40">
                    <span class="text-3xl mb-2">📭</span>
                    <span class="text-sm">暫無賬戶數據</span>
                </div>`;
            return;
        }

        // 記錄本次要保留的 key
        const nextKeys = new Set(series.map(s => s.name));

        // 移除「本次不存在」的舊圖（帳戶被刪除）
        for (const [name, chart] of smallMultiplesMap.entries()) {
            if (!nextKeys.has(name)) {
                chart.destroy();
                smallMultiplesMap.delete(name);
                const card = container.querySelector(`[data-account-key="${CSS.escape(name)}"]`);
                if (card) card.remove();
            }
        }

        // 依序處理每個 series
        series.forEach((s) => {
            let chart = smallMultiplesMap.get(s.name);
            let canvasEl = chart ? chart.canvas : null;
            const lastValue = s.values[s.values.length - 1] || 0;

            // 若帳戶是新的，建立卡片 + canvas
            if (!chart) {
                const card = document.createElement('div');
                card.className = 'bg-base-200/50 border border-base-300/60 rounded-xl p-3';
                card.dataset.accountKey = s.name;
                card.innerHTML = `
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-xs font-bold text-base-content/80 flex items-center gap-1.5">
                            <span class="inline-block w-2 h-2 rounded-full" style="background: ${s.color}"></span>
                            <span class="sm-name"></span>
                        </span>
                        <span class="text-[10px] text-base-content/60 font-mono sm-value"></span>
                    </div>
                    <div style="height: 110px; position: relative;">
                        <canvas></canvas>
                    </div>
                `;
                card.querySelector('.sm-name').textContent = s.name;
                card.querySelector('.sm-value').textContent = `${symbol}${lastValue.toLocaleString()}`;
                container.appendChild(card);

                canvasEl = card.querySelector('canvas');
                const ctx = canvasEl.getContext('2d');

                chart = new Chart(ctx, {
                    type: 'line',
                    data: {
                        labels: data.labels,
                        datasets: [{
                            data: s.values,
                            borderColor: s.color,
                            backgroundColor: s.color + '20',
                            borderWidth: 2,
                            fill: true,
                            tension: 0.4,
                            pointRadius: 2,
                            pointBackgroundColor: s.color,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        animation: false, // small multiples 關閉動畫，初始化更快
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                backgroundColor: 'rgba(20, 18, 18, 0.9)',
                                titleColor: '#FAF9F6',
                                bodyColor: '#E7E5E4',
                                callbacks: {
                                    label: (context) => ` ${symbol}${context.parsed.y.toLocaleString()}`
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: false,
                                grid: { color: palette.grid },
                                ticks: {
                                    color: palette.text + '60',
                                    font: { size: 9, family: 'mono' },
                                    maxTicksLimit: 4,
                                    callback:  (v) => formatAxisTick(v, { unit: 'stock' }), 
                                }
                            },
                            x: {
                                grid: { display: false },
                                ticks: { color: palette.text + '60', font: { size: 9 }, maxTicksLimit: 6 }
                            }
                        }
                    }
                });
                smallMultiplesMap.set(s.name, chart);
            } else {
                // 既有圖：只更新資料
                chart.data.labels = data.labels;
                chart.data.datasets[0].data = s.values;
                chart.data.datasets[0].borderColor = s.color;
                chart.data.datasets[0].backgroundColor = s.color + '20';
                chart.data.datasets[0].pointBackgroundColor = s.color;
                chart.update('none'); // 關動畫

                // 更新文字
                const card = chart.canvas.closest('[data-account-key]');
                if (card) {
                    card.querySelector('.sm-value').textContent = `${symbol}${lastValue.toLocaleString()}`;
                }
            }
        });

        // 依 series 順序重排卡片（避免順序錯亂）
        series.forEach((s) => {
            const card = container.querySelector(`[data-account-key="${CSS.escape(s.name)}"]`);
            if (card) container.appendChild(card);
        });
    }

    // ===== 入口 =====
    function renderByData(data) {
        if (!data) return;
        emitRenderingStart();
        // 用 rAF 讓遮罩先渲染，再執行可能耗時的重繪
        requestAnimationFrame(() => {
            try {
                if (data.isCurrencySmallMultiples) renderCurrencySmallMultiples(data);
				else if (data.isSmallMultiples) renderSmallMultiples(data);
				else if (data.isAssetTrend === true && data.type === 'line') renderAssetLineChart(data);
                else renderChart(data);
            } finally {
                // 再一個 rAF 確保 chart 已繪製到畫布
                requestAnimationFrame(() => emitRenderingEnd());
            }
        });
    }

	// ============================================================
	// 分幣別原幣年資產趨勢（Small Multiples）
	// ============================================================

	// 狀態：獨立於既有 smallMultiplesMap / chartInstance
	const currencyChartsMap = new Map(); // key = currency code, value = Chart

	/**
	 * 取得幣別的線條色（幣別專屬色）；未定義 theme → fallback primary
	 */
	function getCurrencyLineColor(theme) {
		if (theme && CURRENCY_THEME_HEX[theme]) return CURRENCY_THEME_HEX[theme];
		return getSongPalette().primary;
	}

	/**
	 * YoY badge 的 class（宋色語意）
	 */
	function getYoyBadgeClass(yoy) {
		if (yoy === null) return 'bg-base-300/60 text-base-content/50';
		if (yoy > 0) return 'bg-tx-income/10 text-tx-income';
		if (yoy < 0) return 'bg-tx-expense/10 text-tx-expense';
		return 'bg-base-300/60 text-base-content/50';
	}

	function getYoyBadgeText(yoy) {
		if (yoy === null) return '—';
		if (yoy > 0) return `+${yoy}%`;
		return `${yoy}%`;
	}

	/**
	 * 銷毀所有幣別 small multiples
	 */
	function destroyCurrencySmallMultiples() {
		currencyChartsMap.forEach(c => c.destroy());
		currencyChartsMap.clear();
		const container = document.getElementById('currencySmallMultiplesContainer');
		if (container) container.innerHTML = '';
	}

	/**
	 * 自繪首末節點標註 + 期初水位虛線
	 */
	function drawCurrencyAnnotations(chart, values, symbol) {
		const canvas = chart.canvas;
		const card = canvas.closest('[data-currency-key]');
		if (!card) return;

		card.querySelectorAll('.currency-annotation').forEach(el => el.remove());

		const meta = chart.getDatasetMeta(0);
		if (!meta || !meta.data) return;

		const wrapper = canvas.parentElement;
		if (!wrapper) return;
		wrapper.style.position = 'relative';

		const firstIdx = values.findIndex(v => v !== null);
		let lastIdx = -1;
		for (let i = values.length - 1; i >= 0; i--) {
			if (values[i] !== null) { lastIdx = i; break; }
		}
		if (firstIdx === -1) return;

		// 期初水位虛線（首個非 null 值）
		const firstPoint = meta.data[firstIdx];
		if (firstPoint) {
			const line = document.createElement('div');
			line.className = 'currency-annotation absolute pointer-events-none';
			line.style.left = '0';
			line.style.right = '0';
			line.style.top = firstPoint.y + 'px';
			line.style.borderTop = '1px dashed rgba(120, 113, 108, 0.35)';
			wrapper.appendChild(line);
		}

		// 首末數值標註
		const idxs = [firstIdx];
		if (lastIdx !== -1 && lastIdx !== firstIdx) idxs.push(lastIdx);

		idxs.forEach((idx) => {
			const point = meta.data[idx];
			if (!point) return;
			const label = document.createElement('div');
			label.className = 'currency-annotation absolute pointer-events-none text-[9px] font-mono font-bold text-base-content/70';
			label.style.left = point.x + 'px';
			label.style.top = (point.y - 14) + 'px';
			label.style.transform = 'translateX(-50%)';
			label.textContent = symbol + Number(values[idx]).toLocaleString();
			wrapper.appendChild(label);
		});
	}

	/**
	 * 渲染分幣別 small multiples
	 */
	function renderCurrencySmallMultiples(data) {
		const container = document.getElementById('currencySmallMultiplesContainer');
		if (!container) return;

		// 若從其他模式切過來，清掉主圖（不影響既有 smallMultiplesMap）
		if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
		if (currentRenderMode === 'multi') { destroySmallMultiples(); }
		currentRenderMode = null;
		const palette = getSongPalette();
		const years = data.labels || data.years || [];
		const currencies = data.currencies || [];

		// 空資料
		if (currencies.length === 0) {
			destroyCurrencySmallMultiples();
			container.innerHTML = `
				<div class="flex flex-col items-center justify-center py-12 text-base-content/40">
					<span class="text-3xl mb-2">📭</span>
					<span class="text-sm">暫無各幣別資產數據</span>
				</div>`;
			return;
		}

		// 移除本次不存在的幣別
		const nextKeys = new Set(currencies.map(c => c.code));
		for (const [code, chart] of currencyChartsMap.entries()) {
			if (!nextKeys.has(code)) {
				chart.destroy();
				currencyChartsMap.delete(code);
				const card = container.querySelector(`[data-currency-key="${CSS.escape(code)}"]`);
				if (card) card.remove();
			}
		}

		currencies.forEach((c) => {
			let chart = currencyChartsMap.get(c.code);
			const lineColor = getCurrencyLineColor(c.theme);

			if (!chart) {
				// 建立卡片
				const card = document.createElement('div');				
				card.className = 'bg-base-200/50 border border-base-300/60 rounded-xl p-3';
				card.dataset.currencyKey = c.code;
				card.dataset.theme = c.theme || '';
				card.dataset.trend = c.trend;
				card.innerHTML = `
					<div class="flex justify-between items-center mb-2">
						<span class="text-xs font-bold text-base-content/80 flex items-center gap-1.5">
							<span class="inline-block w-2 h-2 rounded-full currency-dot"></span>
							<span class="currency-name"></span>
						</span>
						<span class="currency-meta flex items-center gap-1.5"></span>
					</div>
					<div style="height: 150px; position: relative;">
						<canvas></canvas>
					</div>
				`;
				card.querySelector('.currency-name').textContent = `${c.code} (${c.name})`;
				card.querySelector('.currency-dot').style.background = lineColor;

				const metaEl = card.querySelector('.currency-meta');
				const latestText = document.createElement('span');
				latestText.className = 'text-[10px] text-base-content/70 font-mono currency-latest';
				latestText.textContent = `${c.symbol}${Number(c.latest_value).toLocaleString()}`;
				metaEl.appendChild(latestText);

				const badge = document.createElement('span');
				badge.className = 'currency-yoy text-[9px] font-bold px-1.5 py-0.5 rounded ' + getYoyBadgeClass(c.yoy_change_percent);
				badge.textContent = getYoyBadgeText(c.yoy_change_percent);
				metaEl.appendChild(badge);

				container.appendChild(card);

				const canvasEl = card.querySelector('canvas');
				const ctx = canvasEl.getContext('2d');

				chart = new Chart(ctx, {
					type: 'line',
					data: {
						labels: years,
						datasets: [{
							data: c.data,
							borderColor: lineColor,
							backgroundColor: lineColor + '26',
							borderWidth: 2,
							fill: true,
							tension: 0.4,
							spanGaps: false,
							pointRadius: 2,
							pointBackgroundColor: CURRENCY_POINT_COLOR,
							pointBorderWidth: 0,
						}]
					},
					options: {
						responsive: true,
						maintainAspectRatio: false,
						animation: false,
						interaction: { mode: 'index', intersect: false },
						plugins: {
							legend: { display: false },
							tooltip: {
								backgroundColor: 'rgba(20, 18, 18, 0.9)',
								titleColor: '#FAF9F6',
								bodyColor: '#E7E5E4',
								callbacks: {
									label: (ctx) => {
										const v = ctx.parsed.y;
										if (v === null) return ` ${c.symbol}—`;
										return ` ${c.symbol}${Number(v).toLocaleString()}`;
									}
								}
							}
						},
						scales: {
							y: {
								beginAtZero: false,
								grace: '10%',
								grid: { color: palette.grid },
								ticks: {
									color: palette.text + '60',
									font: { size: 9, family: 'mono' },
									maxTicksLimit: 4,
									callback: (v) => formatAxisTick(v, { unit: 'wan' }),
								},
								afterFit: (scale) => { scale.width = 44; },
							},
							x: {
								grid: { display: false },
								ticks: {
									color: palette.text + '60',
									font: { size: 9 },
									maxTicksLimit: 6,
								}
							}
						},
						onClick: (evt, elements) => {
							if (elements.length > 0) {
								syncCurrencyTooltip(elements[0].index);
							}
						},
						onHover: (evt, elements) => {
							if (elements.length > 0 && !isTouchDevice()) {
								syncCurrencyTooltip(elements[0].index);
							}
						},
					}
				});

				currencyChartsMap.set(c.code, chart);

				requestAnimationFrame(() => {
					drawCurrencyAnnotations(chart, c.data, c.symbol);
				});
			} else {
				// 既有圖：更新資料與顏色
				chart.data.labels = years;
				chart.data.datasets[0].data = c.data;
				chart.data.datasets[0].borderColor = lineColor;
				chart.data.datasets[0].backgroundColor = lineColor + '26';
				chart.data.datasets[0].pointBackgroundColor = CURRENCY_POINT_COLOR;
				chart.update('none');

				const card = chart.canvas.closest('[data-currency-key]');
				if (card) {
					card.dataset.trend = c.trend;
					card.dataset.theme = c.theme || '';
					card.querySelector('.currency-dot').style.background = lineColor;
					card.querySelector('.currency-latest').textContent =
						`${c.symbol}${Number(c.latest_value).toLocaleString()}`;
					const badge = card.querySelector('.currency-yoy');
					if (badge) {
						badge.className = 'currency-yoy text-[9px] font-bold px-1.5 py-0.5 rounded ' + getYoyBadgeClass(c.yoy_change_percent);
						badge.textContent = getYoyBadgeText(c.yoy_change_percent);
					}
				}

				requestAnimationFrame(() => {
					drawCurrencyAnnotations(chart, c.data, c.symbol);
				});
			}
		});

		// 依 currencies 順序重排卡片
		currencies.forEach((c) => {
			const card = container.querySelector(`[data-currency-key="${CSS.escape(c.code)}"]`);
			if (card) container.appendChild(card);
		});
	}

	/**
	 * 同步所有幣別卡片的 Tooltip（依 dataIndex）
	 */
	let currencyTooltipSyncLock = false;
	function syncCurrencyTooltip(dataIndex) {
		if (currencyTooltipSyncLock) return;
		currencyTooltipSyncLock = true;
		currencyChartsMap.forEach((chart) => {
			if (!chart || !chart.data.labels || dataIndex >= chart.data.labels.length) return;
			const meta = chart.getDatasetMeta(0);
			if (!meta || !meta.data || !meta.data[dataIndex]) return;
			chart.tooltip.setActiveElements([{ datasetIndex: 0, index: dataIndex }], { x: 0, y: 0 });
			chart.update('none');
		});
		setTimeout(() => { currencyTooltipSyncLock = false; }, 80);
	}

	function isTouchDevice() {
		return window.matchMedia('(hover: none)').matches || 'ontouchstart' in window;
	}

    // ===== 初始化 =====
    setTimeout(function() {
        const initialData = @json($chartData ?? null);
        renderByData(initialData);		
		const initialCurrencyData = @json($currencyChartData ?? null);
		if (initialCurrencyData) renderCurrencySmallMultiples(initialCurrencyData);

        Livewire.on('refreshChart', (data) => {
            if (data && data[0]) renderByData(data[0]);
			
			// 圖例列數可能改變，補一次 resize
			requestAnimationFrame(() => {
				if (chartInstance) chartInstance.resize();
				smallMultiplesMap.forEach(c => c.resize());
			});
        });
		
		Livewire.on('refreshCurrencyChart', (data) => {
			if (data && data[0]) renderCurrencySmallMultiples(data[0]);
		});

        // 主題切換：重建（顏色需重算），但保留結構
        const observer = new MutationObserver(() => {
            const fresh = @json($chartData ?? null);
            if (fresh) {
                // 主題變更需重建 chart（顏色寫在 config 內）
                destroySmallMultiples();
                if (chartInstance) { chartInstance.destroy(); chartInstance = null; }
                currentRenderMode = null;
                renderByData(fresh);
				// ★ 幣別 small multiples 只重建顏色（用現有 chart 的 data，不依賴 json 初始快照）
				if (currencyChartsMap.size > 0) {
					const palette = getSongPalette();
					currencyChartsMap.forEach((chart) => {
						const card = chart.canvas.closest('[data-currency-key]');
						const theme = card?.dataset.theme || null;
						const lineColor = getCurrencyLineColor(theme);
						chart.data.datasets[0].borderColor = lineColor;
						chart.data.datasets[0].backgroundColor = lineColor + '26';
						chart.data.datasets[0].pointBackgroundColor = CURRENCY_POINT_COLOR;
						chart.options.scales.y.grid.color = palette.grid;
						chart.options.scales.y.ticks.color = palette.text + '60';
						chart.options.scales.x.ticks.color = palette.text + '60';
						chart.update('none');
						if (card) {
							card.querySelector('.currency-dot').style.background = lineColor;
							const values = chart.data.datasets[0].data;
							const symbol = card.querySelector('.currency-latest')?.textContent?.match(/^[^\d-]+/)?.[0] || '';
							requestAnimationFrame(() => drawCurrencyAnnotations(chart, values, symbol));
						}
					});
				}
            }
        });
        observer.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

        // resize：只 resize，不重建
        let resizeTimer;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimer);
            resizeTimer = setTimeout(() => {
                if (chartInstance) chartInstance.resize();
                smallMultiplesMap.forEach(c => c.resize());
				currencyChartsMap.forEach(c => c.resize());
            }, 250);
        });
    }, 100);
});
</script>
@endpush