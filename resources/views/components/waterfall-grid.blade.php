@props([
    'loadMoreUrl' => null,
    'hasMore' => false,
    'class' => '',
])

<div
    x-data="waterfallGrid({
        loadMoreUrl: @js($loadMoreUrl),
        hasMore: @js($hasMore),
    })"
    x-init="init()"
    {{ $attributes->merge(['class' => 'waterfall-grid-container ' . $class]) }}
>
    <div class="waterfall-grid columns-1 sm:columns-2 lg:columns-3 xl:columns-4 gap-4 space-y-4" id="waterfall-grid-slot">
        {{ $slot }}
    </div>

    @if($loadMoreUrl && $hasMore)
        <div x-show="hasMore && !loading" class="flex justify-center py-8" id="waterfall-load-trigger">
            <button
                type="button"
                @click="loadMore()"
                class="px-6 py-2 text-sm text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition-colors"
            >
                {{ __('Load more') }}
            </button>
        </div>
        <div x-show="loading" class="py-8 space-y-4">
            <div class="columns-1 sm:columns-2 lg:columns-3 xl:columns-4 gap-4 space-y-4">
                @for ($i = 0; $i < 4; $i++)
                    <div class="break-inside-avoid mb-4 rounded-xl overflow-hidden border border-gray-100 dark:border-gray-700 bg-white dark:bg-gray-800">
                        <div class="aspect-[3/4] animate-pulse bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-gray-700 dark:via-gray-600 dark:to-gray-700"></div>
                        <div class="p-3 space-y-2">
                            <div class="h-4 rounded bg-gray-200 dark:bg-gray-700 animate-pulse"></div>
                            <div class="h-4 rounded bg-gray-200 dark:bg-gray-700 animate-pulse w-5/6"></div>
                            <div class="h-3 rounded bg-gray-200 dark:bg-gray-700 animate-pulse w-2/3"></div>
                        </div>
                    </div>
                @endfor
            </div>
            <div class="flex justify-center">
                <svg class="animate-spin h-7 w-7 text-primary-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                </svg>
            </div>
        </div>
    @endif
</div>

