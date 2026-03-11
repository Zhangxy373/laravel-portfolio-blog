@props([
    'action',
    'placeholder' => 'Search...',
    'categories' => [],
    'currentCategory' => null,
    'locale' => null,
    'showAllLabel' => 'All',
    'categoryRoute' => 'portfolio.type',
    'searchName' => 'search',
    'filterItems' => null,
])

<div class="sticky top-0 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur-sm border-b border-gray-100 dark:border-gray-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 space-y-4">
        <form action="{{ $action }}" method="GET" class="relative">
            @if($locale)
                <input type="hidden" name="locale" value="{{ $locale }}">
            @endif
            <input type="text"
                   name="{{ $searchName }}"
                   value="{{ request($searchName) }}"
                   placeholder="{{ $placeholder }}"
                   class="w-full px-5 py-3 pl-12 bg-gray-100 dark:bg-gray-800 border-0 rounded-full text-sm focus:ring-2 focus:ring-primary-500 focus:bg-white dark:focus:bg-gray-700 transition-all">
            <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
            </svg>
        </form>

        <div class="flex items-center gap-2 overflow-x-auto pb-2 scrollbar-hide">
            @if($filterItems !== null)
                @foreach($filterItems as $item)
                    <a href="{{ $item['url'] }}"
                       class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-all whitespace-nowrap {{ ($item['active'] ?? false) ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                        {{ $item['label'] }}
                    </a>
                @endforeach
            @else
                <a href="{{ $action }}"
                   class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-all whitespace-nowrap {{ !$currentCategory ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                    {{ $showAllLabel }}
                </a>
                @foreach($categories as $category)
                    @php $catTranslation = $category->getTranslationOrFallback($locale); @endphp
                    @if($catTranslation)
                        <a href="{{ route($categoryRoute, ['locale' => $locale, 'type' => $catTranslation->slug]) }}"
                           class="flex-shrink-0 px-4 py-2 rounded-full text-sm font-medium transition-all whitespace-nowrap {{ $currentCategory === $catTranslation->slug ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 hover:bg-gray-200 dark:hover:bg-gray-700' }}">
                            {{ $catTranslation->name }}
                        </a>
                    @endif
                @endforeach
            @endif
        </div>
    </div>
</div>
