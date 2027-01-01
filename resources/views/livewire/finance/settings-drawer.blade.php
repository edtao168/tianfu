{{-- resources/views/livewire/finance/settings-drawer.blade.php --}}
@php
    $drawerItems = [
        [
            'label' => '成員管理',
            'desc' => '姓名、頭像、聯絡方式',
            'icon' => 'heroicon-o-user',
            'href' => route('finance.users'),
            'action' => null,
            'tone' => 'green',
        ],
        [
            'label' => '修改密碼',
            'desc' => '更新目前帳號登入密碼',
            'icon' => 'heroicon-o-key',
            'href' => route('password.change'),
            'action' => null,
            'tone' => 'dark',
        ],
        [
            'label' => '分類管理',
            'desc' => '編輯收支類別與圖標',
            'icon' => 'heroicon-o-tag',
            'href' => null,
            'action' => 'openCategoryManager',
            'tone' => 'blue',
        ],
        [
            'label' => '匯率設定',
            'desc' => '管理多幣別與換算基準',
            'icon' => 'heroicon-o-currency-dollar',
            'href' => route('finance.currencies'),
            'action' => null,
            'tone' => 'orange',
        ],
        [
            'label' => '定期收支管理',
            'desc' => '設定地價稅、牌照稅等排程',
            'icon' => 'heroicon-o-arrow-path',
            'href' => route('finance.recurring'),
            'action' => null,
            'tone' => 'purple',
        ],
        [
            'label' => '數據備份',
            'desc' => '匯出 / 匯入資料',
            'icon' => 'heroicon-o-arrow-down-tray',
            'href' => route('finance.backup'),
            'action' => null,
            'tone' => 'green',
        ],
        [
            'label' => '關於',
            'desc' => '版本資訊、手冊與聯絡',
            'icon' => 'heroicon-o-information-circle',
            'href' => route('finance.about'),
            'action' => null,
            'tone' => 'blue',
        ],
    ];

    $toneGradients = [
        'green'  => 'from-[var(--song-jade)] to-emerald-700',
        'dark'   => 'from-[var(--song-ink)] to-stone-600',
        'blue'   => 'from-[var(--song-sky)] to-sky-700',
        'orange' => 'from-[rgb(var(--card-orange-rgb))] to-amber-600',
        'purple' => 'from-[rgb(var(--card-purple-rgb))] to-purple-700',
    ];
@endphp

<div>
    <x-drawer wire:model="isOpen" title="系統設置" subtitle="帳戶與偏好設定" right class="w-11/12 max-w-[380px] bg-stone-50/95 backdrop-blur-xl">
        {{-- Menu List --}}
        <div class="space-y-3 py-2">
            <!-- 介面主題選擇區塊 -->
            <div class="px-2 py-3 bg-base-200/50 rounded-2xl border border-base-200">
                <div class="text-xs font-bold opacity-70 mb-2.5 px-2 flex items-center gap-1.5">
                    <x-heroicon-o-swatch class="w-4 h-4" />
                    <span>介面主題</span>
                </div>
                <div class="grid grid-cols-3 gap-1.5 bg-base-300/40 p-1 rounded-xl">
                    <button type="button"
                            @click="setTheme('system')"
                            :class="theme === 'system' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        跟隨系統
                    </button>
                    <button type="button"
                            @click="setTheme('dark')"
                            :class="theme === 'dark' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        玄英
                    </button>
                    <button type="button"
                            @click="setTheme('light')"
                            :class="theme === 'light' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        霜華
                    </button>
                </div>
            </div>

            <!-- 字體大小選擇區塊 -->
            <div class="px-2 py-3 bg-base-200/50 rounded-2xl border border-base-200">
                <div class="text-xs font-bold opacity-70 mb-2.5 px-2 flex items-center gap-1.5">
                    <x-heroicon-o-adjustments-vertical class="w-4 h-4" />
                    <span>字體大小</span>
                </div>
                <div class="grid grid-cols-3 gap-1.5 bg-base-300/40 p-1 rounded-xl">
                    <button type="button"
                            @click="setFontSize('sm')"
                            :class="fontSize === 'sm' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        精簡 (小)
                    </button>
                    <button type="button"
                            @click="setFontSize('base')"
                            :class="fontSize === 'base' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        標準 (中)
                    </button>
                    <button type="button"
                            @click="setFontSize('lg')"
                            :class="fontSize === 'lg' ? 'bg-base-100 text-teal-600 dark:text-teal-400 shadow-sm font-bold' : 'opacity-70 hover:opacity-100'"
                            class="py-1.5 text-xs rounded-lg transition-all duration-200 song-interactive">
                        清晰 (大)
                    </button>
                </div>
            </div>

            @foreach ($drawerItems as $item)
                @php
                    $rowClass = 'flex w-full group items-center gap-4 px-4 py-3.5 rounded-xl hover:bg-base-200/60 transition-all duration-200 border border-transparent hover:border-base-200 song-interactive';
                    $iconGradient = $toneGradients[$item['tone']] ?? $toneGradients['blue'];
                @endphp

                @if ($item['href'])
                    <a href="{{ $item['href'] }}" wire:click="close" class="{{ $rowClass }}">
                @else
                    <button type="button" wire:click="{{ $item['action'] }}" class="{{ $rowClass }}">
                @endif
                    <div class="w-11 h-11 rounded-xl bg-gradient-to-br {{ $iconGradient }} flex items-center justify-center shadow-sm group-hover:shadow-md transition-shadow"
                         style="box-shadow: inset 0 1px 0 var(--song-edge-light), inset 0 -1px 0 var(--song-edge-dark), 0 2px 4px var(--song-drop);">
                        <x-dynamic-component :component="$item['icon']" class="w-5 h-5 text-white" />
                    </div>
                    <div class="flex-1 text-left">
                        <div class="font-semibold text-base-content">{{ $item['label'] }}</div>
                        <div class="text-xs opacity-60">{{ $item['desc'] }}</div>
                    </div>
                    <x-heroicon-o-chevron-right class="w-4 h-4 opacity-40 group-hover:opacity-80 transition-opacity" />
                @if ($item['href'])
                    </a>
                @else
                    </button>
                @endif
            @endforeach
        </div>

        {{-- Footer --}}
        <x-slot:actions>
            <form method="POST" action="{{ route('logout') }}" class="w-full">
                @csrf
                <button type="submit" class="btn-red w-full flex items-center justify-center gap-2 py-3">
                    <x-heroicon-o-arrow-left-on-rectangle class="w-5 h-5" />
                    <span>安全登出</span>
                </button>
            </form>
        </x-slot:actions>
    </x-drawer>
</div>