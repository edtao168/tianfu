{{-- resources/views/livewire/finance/user-index.blade.php --}}
<div class="p-4 sm:p-6 max-w-7xl mx-auto space-y-6">

    {{-- 頁頭 --}}
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-base-200 pb-4">
        <div>
            <h1 class="text-lg font-bold tracking-wider text-base-content flex items-center gap-2">
                <span class="w-1.5 h-4 rounded-full bg-teal-600"></span>
                成員管理
            </h1>
            <p class="text-xs text-base-content/60 mt-1">本帳本的所有成員</p>
        </div>
        <div class="flex items-center gap-2 w-full sm:w-auto">
            <x-input wire:model.live.debounce.400ms="search" icon="o-magnifying-glass" placeholder="搜尋姓名或信箱..." class="rounded-xl flex-1 sm:flex-initial" clearable />
            @if($isOwner)
                <x-button label="新增成員" icon="o-user-plus" class="btn-green song-interactive" wire:click="openCreate" />
            @endif
        </div>
    </div>

    {{-- 卡片網格 --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse($users as $user)
            <div
                wire:key="member-card-{{ $user->id }}"
                class="clickable-card song-interactive bg-base-100 rounded-2xl border border-base-300 shadow-sm p-4 sm:p-5
                       transition-all duration-200 hover:bg-base-200/30 hover:shadow-md cursor-pointer group
                       data-loading:opacity-50 data-loading:pointer-events-none"
                wire:click="view({{ $user->id }})"
            >
                <div class="flex items-start gap-3">
                    <div class="w-14 h-14 rounded-full border border-base-200 shadow-sm overflow-hidden flex-shrink-0 group-hover:border-teal-200 transition-colors">
                        <img
                            src="{{ $user->photo_path ? asset('storage/' . $user->photo_path) : asset('me.jpg') }}"
                            class="w-full h-full object-cover"
                            alt="{{ $user->name }}"
                        />
                    </div>

                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-base text-base-content truncate">{{ $user->name }}</span>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-base-content/60 shrink-0">
                                {{ $user->pivot->role ?? 'member' }}
                            </span>
                        </div>

                        <p class="text-xs text-base-content/60 truncate">{{ $user->email }}</p>

                        <div class="flex flex-wrap gap-1.5 pt-1">
                            @if(!empty($user->contacts['line']))
                                <span class="inline-flex items-center gap-0.5 text-[10px] bg-sky-50 text-sky-600 px-2 py-0.5 rounded-full border border-sky-100/50">
                                    <x-icon name="o-chat-bubble-left" class="w-3 h-3" /> Line
                                </span>
                            @endif
                            @if(!empty($user->contacts['carrier_num']))
                                <span class="inline-flex items-center gap-0.5 text-[10px] bg-amber-50 text-amber-600 px-2 py-0.5 rounded-full border border-amber-100/50">
                                    <x-icon name="o-qr-code" class="w-3 h-3" /> 載具
                                </span>
                            @endif
                            <span class="inline-flex items-center text-[10px] {{ $user->is_active ? 'bg-teal-50 text-teal-600' : 'bg-rose-50 text-rose-500' }} px-2 py-0.5 rounded-full border {{ $user->is_active ? 'border-teal-100/50' : 'border-rose-100/50' }}">
                                {{ $user->is_active ? '● 啟用' : '● 凍結' }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- 卡片底部：移出（owner 不顯示） --}}
                {{-- 修正：改用 wire:click.stop（Livewire 原生修飾符），不用 Alpine @click.stop，避免兩套事件系統打架 --}}
                <div class="flex justify-end mt-3 pt-2 border-t border-base-200">
                    @if(($user->pivot->role ?? null) !== 'owner')
                        @if($isOwner)
                            <x-button
                                icon="o-arrow-right-on-rectangle"
                                label="移出"
                                class="btn-red btn-sm song-interactive"
                                wire:confirm="確定要將「{{ $user->name }}」移出此帳本嗎？（帳號會保留）"
                                wire:click.stop="removeMember({{ $user->id }})"
                            />
                        @endif
                    @else
                        <span class="text-[10px] text-base-content/40">帳本擁有者</span>
                    @endif
                </div>
            </div>
        @empty
            <div class="col-span-full">
                <div class="text-center py-16 bg-base-200/30 rounded-2xl border-2 border-dashed border-base-300">
                    <x-icon name="o-user-group" class="w-12 h-12 text-base-content/40 mx-auto mb-3" />
                    <p class="text-base-content/60 font-medium">
                        {{ $search !== '' ? '找不到符合的成員' : '還沒有帳本成員' }}
                    </p>
                    <p class="text-xs text-base-content/40 mt-1">
                        {{ $search !== '' ? '試試其他關鍵字' : ($isOwner ? '點擊「新增成員」開始新增' : '') }}
                    </p>
                </div>
            </div>
        @endforelse
    </div>

    {{-- 詳情 Modal --}}
    {{-- 加 wire:key 避免 Livewire 重複 morph 造成 modal 開啟時序抖動 --}}
    <x-modal wire:model="viewDrawer" title="成員詳情" separator size="md" class="backdrop-blur" wire:key="member-view-modal">
        <div class="space-y-5">
            @if($viewingUser)
                <div class="flex flex-col items-center py-2" wire:key="viewing-{{ $viewingUser->id }}">
                    <div class="w-24 h-24 rounded-full overflow-hidden border-2 border-base-200 shadow-sm mb-3">
                        <img src="{{ $viewingUser->photo_path ? asset('storage/' . $viewingUser->photo_path) : asset('me.jpg') }}" class="w-full h-full object-cover" alt="{{ $viewingUser->name }}" />
                    </div>
                    <h2 class="text-lg font-bold">{{ $viewingUser->name }}</h2>
                    <p class="text-xs text-base-content/60">{{ $viewingUser->email }}</p>
                    <span class="mt-2 badge badge-outline badge-sm">{{ $viewingUser->pivot->role ?? 'member' }}</span>
                </div>

                <div class="rounded-xl border border-base-200 divide-y divide-base-200" wire:key="viewing-info-{{ $viewingUser->id }}">
                    <div class="flex justify-between px-3 py-2 text-sm">
                        <span class="text-base-content/60">電話</span>
                        <span>{{ $viewingUser->phone ?: '未填' }}</span>
                    </div>
                    <div class="flex justify-between px-3 py-2 text-sm">
                        <span class="text-base-content/60">Line</span>
                        <span>{{ $viewingUser->contacts['line'] ?? '未填' }}</span>
                    </div>
                    <div class="flex justify-between px-3 py-2 text-sm">
                        <span class="text-base-content/60">載具</span>
                        <span>{{ $viewingUser->contacts['carrier_num'] ?? '未填' }}</span>
                    </div>
                    <div class="flex justify-between px-3 py-2 text-sm">
                        <span class="text-base-content/60">建檔日期</span>
                        <span>{{ $viewingUser->pivot->created_at ? \Carbon\Carbon::parse($viewingUser->pivot->created_at)->format('Y-m-d') : '—' }}</span>
                    </div>
                    <div class="flex justify-between px-3 py-2 text-sm">
                        <span class="text-base-content/60">狀態</span>
                        <span class="{{ $viewingUser->is_active ? 'text-teal-600' : 'text-rose-500' }}">
                            {{ $viewingUser->is_active ? '啟用' : '凍結' }}
                        </span>
                    </div>
                </div>
            @else
                <div class="flex flex-col items-center justify-center py-16 text-base-content/40">
                    <x-icon name="o-user-circle" class="w-12 h-12 mb-2" />
                    <p class="text-sm">載入成員資料中…</p>
                </div>
            @endif
        </div>

        <x-slot:actions>
            <div class="flex justify-end gap-2 w-full">
                <x-button label="關閉" icon="o-x-mark" wire:click="closeView" class="btn-light song-interactive" />
                @if($viewingUser && $isOwner)
                    <x-button label="編輯" icon="o-pencil" wire:click="openEdit({{ $viewingUser->id }})" class="btn-green song-interactive" />
                @endif
            </div>
        </x-slot:actions>
    </x-modal>

    {{-- 新增 / 編輯 Modal --}}
    <x-modal wire:model="userModal" title="{{ $editingUserId ? '編輯成員' : '新增成員' }}" separator size="lg" wire:key="member-form-modal">
        <x-form wire:submit="save" class="flex flex-col h-full overflow-hidden">

            <div class="overflow-y-auto flex-1 min-h-0 pr-1 space-y-4 max-h-[43dvh] md:max-h-[58dvh] overscroll-contain">
                @if($generatedPassword)
                    <div class="rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm">
                        <p class="font-semibold text-warning mb-1">初始密碼（僅顯示一次）</p>
                        <p class="font-mono text-lg tracking-wider">{{ $generatedPassword }}</p>
                        <p class="text-xs text-base-content/60 mt-1">請立即告知成員，關閉後不再顯示。</p>
                    </div>
                @endif

                <div class="flex justify-center py-2">
                    <div class="relative">
                        <div class="h-24 w-24 rounded-full border-2 border-base-300 overflow-hidden bg-base-100 shadow-inner">
                            @if ($photo)
                                <img src="{{ $photo->temporaryUrl() }}" class="h-full w-full object-cover" />
                            @elseif ($photo_path)
                                <img src="{{ asset('storage/' . $photo_path) }}" class="h-full w-full object-cover" />
                            @else
                                <div class="h-full w-full flex flex-col items-center justify-center text-base-content/40">
                                    <x-icon name="o-camera" class="w-6 h-6 mb-0.5" />
                                    <span class="text-[10px] font-medium">上傳頭像</span>
                                </div>
                            @endif
                        </div>
                        <input type="file" accept="image/*" class="absolute inset-0 opacity-0 cursor-pointer" wire:model="photo" />
                    </div>
                </div>

                <x-input label="姓名" wire:model="name" icon="o-user" required />

                @if($editingUserId)
                    <x-input label="登入 Email（不可修改）" wire:model="email" icon="o-envelope" disabled />
                @else
                    <x-input label="登入 Email" wire:model="email" type="email" icon="o-envelope" required />
                @endif

                <x-input label="聯絡電話" wire:model="phone" icon="o-phone" />

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <x-input label="Line ID" wire:model="line_id" icon="o-chat-bubble-left-right" />
                    <x-input label="載具流水號" wire:model="carrier_num" placeholder="/ABC1234" icon="o-qr-code" />
                </div>
            </div>

            <x-slot:actions>
                <div class="grid grid-cols-2 gap-2 w-full">
                    <x-button label="關閉" icon="o-x-mark" class="btn-light song-interactive" wire:click="closeUserModal" type="button" />
                    @if(!$generatedPassword)
                        <x-button label="儲存" :icon="$editingUserId ? 'o-check' : 'o-plus'" type="submit" class="btn-green song-interactive" spinner="save" />
                    @endif
                </div>
            </x-slot:actions>
        </x-form>
    </x-modal>
</div>