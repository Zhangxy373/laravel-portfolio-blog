<x-app-layout
    :title="__('Search') . ' - ' . config('app.name')"
    robots="noindex,follow">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <form method="GET" action="{{ route('search', ['locale' => $locale]) }}" class="mb-6">
            <div class="relative">
                <input
                    type="text"
                    name="q"
                    value="{{ $query }}"
                    placeholder="{{ __('Search posts and portfolio...') }}"
                    class="w-full px-5 py-3 pl-12 rounded-full bg-gray-100 dark:bg-gray-800 border-0 focus:ring-2 focus:ring-primary-500"
                >
                <svg class="absolute left-4 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </form>

        @if($query && $results->count() > 0)
            <div class="space-y-4">
                @foreach($results as $item)
                    @php $trans = $item->getTranslationOrFallback($locale); @endphp
                    @if($trans)
                        <a
                            href="{{ route($item->type === 'portfolio' ? 'portfolio.show' : 'blog.show', ['locale' => $locale, 'slug' => $trans->slug]) }}"
                            class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 p-5 hover:border-primary-500/40 transition-colors"
                        >
                            <div class="text-xs uppercase text-gray-500 mb-2">{{ $item->type }}</div>
                            <h2 class="font-semibold text-lg text-gray-900 dark:text-white mb-1">{{ $trans->title }}</h2>
                            <p class="text-sm text-gray-600 dark:text-gray-300 line-clamp-2">{{ $trans->excerpt }}</p>
                        </a>
                    @endif
                @endforeach
            </div>
            <div class="mt-8">{{ $results->links() }}</div>
        @elseif($query)
            <div class="text-center py-20 text-gray-500">{{ __('No posts found.') }}</div>
        @else
            <div class="text-center py-20 text-gray-500">{{ __('Search') }}</div>
        @endif
    </div>
</x-app-layout>
