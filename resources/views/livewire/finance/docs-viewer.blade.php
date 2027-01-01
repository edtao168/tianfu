{{-- resources/views/livewire/finance/docs-viewer.blade.php --}}
<div class="space-y-4">
    {{-- 頁面標題 --}}
    <div class="flex items-center justify-between gap-3">
        <h1 class="text-2xl font-bold flex items-center gap-2">
            <x-icon name="o-book-open" class="w-7 h-7 text-tx-transfer" />
            操作手冊
        </h1>

        <x-button
            label="上一頁"
            icon="o-arrow-left"
            onclick="window.history.back()"
            class="btn-sm bg-base-100 border-base-300 text-base-content hover:bg-base-200 song-interactive"
        />
    </div>

    <div class="grid grid-cols-12 gap-6">
        {{-- 目錄側邊欄 --}}
        <div class="col-span-12 md:col-span-4 lg:col-span-3">
            <x-card shadow class="bg-base-100">
                <x-menu>
                    @foreach($articles as $doc)
                        <x-menu-item 
                            title="{{ $doc['title'] }}" 
                            wire:click="selectArticle('{{ $doc['slug'] }}')" 
                            class="{{ $currentSlug === $doc['slug'] ? 'bg-base-200 text-tx-transfer font-bold rounded-xl' : 'text-base-content/80 hover:bg-base-200/60 rounded-xl' }}"
                        />
                    @endforeach
                </x-menu>
            </x-card>
        </div>

        {{-- 文章內容顯示區 --}}
        <div class="col-span-12 md:col-span-8 lg:col-span-9">
            <x-card shadow class="bg-base-100">
                <article class="prose max-w-none dark:prose-invert">
                    {!! $renderedHtml !!}
                </article>
            </x-card>
        </div>
    </div>
</div>