{{-- resources/views/livewire/finance/contact-index.blade.php --}}
<div class="p-6 max-w-xl mx-auto space-y-6">
    
    {{-- 頁頭區 --}}
    <div class="flex justify-between items-center gap-3 border-b border-base-300 pb-4">
        <div>
            <h1 class="text-lg font-bold tracking-wider text-base-content flex items-center gap-2">
                <span class="w-1.5 h-4 rounded-full bg-tx-transfer"></span>
                聯絡我
            </h1>
            <p class="text-xs text-base-content/60 mt-1">遇到問題、有新想法，或想加入我們的社群討論？</p>
        </div>

        <x-button
            label="上一頁"
            icon="o-arrow-left"
            onclick="window.history.back()"
            class="btn-sm bg-base-100 border-base-300 text-base-content hover:bg-base-200 song-interactive"
        />
    </div>

    {{-- 社群導流區塊 --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        {{-- 粉絲專頁卡片 --}}
        <x-card class="bg-base-100 border border-base-300 shadow-sm hover:border-base-content/30 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute right-0 bottom-0 translate-x-6 translate-y-6 text-base-content/10 pointer-events-none z-0 transition-all duration-500 group-hover:scale-110 group-hover:rotate-6">
                <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                </svg>
            </div>

            <div class="flex items-start gap-3 relative z-10">
                <div class="p-2 bg-base-200 rounded-lg text-base-content flex-shrink-0">
                    <x-icon name="o-megaphone" class="w-6 h-6" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-base-content">官方粉絲專頁</h3>
                    <p class="text-xs text-base-content/70 leading-relaxed">發布最新公告與系統功能更新動態。</p>
                    <div class="pt-2">
                        <a href="https://www.facebook.com/profile.php?id=61592065435427" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-tx-transfer hover:underline underline-offset-4">
                            前往粉絲專頁
                            <x-icon name="o-arrow-top-right-on-square" class="w-3 h-3" />
                        </a>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- 不公開社團卡片 --}}
        <x-card class="bg-base-100 border border-base-300 shadow-sm hover:border-base-content/30 transition-all duration-300 relative overflow-hidden group">
            <div class="absolute right-0 bottom-0 translate-x-6 translate-y-6 text-base-content/10 pointer-events-none z-0 transition-all duration-500 group-hover:scale-110 group-hover:rotate-6">
                <svg class="w-32 h-32" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M22 12c0-5.523-4.477-10-10-10S2 6.477 2 12c0 4.991 3.657 9.128 8.438 9.878v-6.987h-2.54V12h2.54V9.797c0-2.506 1.492-3.89 3.777-3.89 1.094 0 2.238.195 2.238.195v2.46h-1.26c-1.243 0-1.63.771-1.63 1.562V12h2.773l-.443 2.89h-2.33v6.988C18.343 21.128 22 16.991 22 12z" />
                </svg>
            </div>

            <div class="flex items-start gap-3 relative z-10">
                <div class="p-2 bg-base-200 rounded-lg text-base-content flex-shrink-0">
                    <x-icon name="o-users" class="w-6 h-6" />
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-bold text-base-content">專屬社團</h3>
                    <p class="text-xs text-base-content/70 leading-relaxed">供真實用戶交流體驗、提出痛點與深度改進建議。</p>
                    <div class="pt-2">
                        <a href="https://www.facebook.com/groups/2592726791129880" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-tx-transfer hover:underline underline-offset-4">
                            申請加入社團
                            <x-icon name="o-arrow-top-right-on-square" class="w-3 h-3" />
                        </a>
                    </div>
                </div>
            </div>
        </x-card>
    </div>

    {{-- 分隔線 --}}
    <div class="relative flex py-2 items-center">
        <div class="flex-grow border-t border-base-300"></div>
        <span class="flex-shrink mx-4 text-xs text-base-content/50 font-medium">或填寫下方表單直接回報</span>
        <div class="flex-grow border-t border-base-300"></div>
    </div>

    {{-- 回報表單 --}}
    <x-card class="bg-base-100 border border-base-300 shadow-sm">
        <form wire:submit.prevent="submitForm" class="space-y-4">
            
            {{-- 類型選擇（獨立 div 容器包裹，確保樣式與 Livewire DOM 綁定不互相干擾） --}}
            <div class="space-y-2">
                <div class="bg-base-200 border border-base-300 rounded-xl p-3">
                    <x-radio 
                        label="反饋類型" 
                        :options="[
                            ['id' => 'suggestion', 'name' => '功能建議與改善'],
                            ['id' => 'bug', 'name' => '系統故障 / Bug 回報'],
                        ]" 
                        wire:model="type" 
                        class="gap-4" 
                    />
                </div>
            </div>

            {{-- 聯絡 Email --}}
            <x-input 
                label="您的聯絡電子郵件 (選填)" 
                placeholder="example@email.com" 
                wire:model="email" 
                icon="o-envelope" 
                class="bg-base-200 border-base-300 rounded-xl" 
            />

            {{-- 詳細內容 --}}
            <x-textarea 
                label="反饋內容詳細說明" 
                placeholder="請填寫您希望新增的功能或遇到的 Bug 細節（至少 5 個字）..." 
                wire:model="content" 
                rows="3" 
                class="bg-base-200 border-base-300 rounded-xl" 
            />

            {{-- 提交按鈕 --}}
            <div class="flex justify-end">
                <x-button label="送出反饋" icon="o-paper-airplane" type="submit" class="btn-purple song-interactive" spinner="submitForm" />
            </div>
        </form>
    </x-card>
</div>