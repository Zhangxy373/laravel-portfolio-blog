<x-app-layout :title="__('Portfolio') . ' - ' . config('app.name')">
    {{-- Search and Filter Bar --}}
    <x-search-filter-bar 
        :action="route('portfolio.index', ['locale' => $locale])"
        :placeholder="__('Search portfolio...')"
        :categories="$categories"
        :currentCategory="$type"
        :locale="$locale"
        :showAllLabel="__('All')"
        categoryRoute="portfolio.type"
    />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if($portfolios->isEmpty())
            <div class="text-center py-20">
                <svg class="w-16 h-16 mx-auto text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No portfolio items found.') }}</p>
                @if(request('search'))
                    <a href="{{ route('portfolio.index', ['locale' => $locale]) }}" 
                       class="inline-block mt-4 text-primary-600 dark:text-primary-400 hover:underline">
                        {{ __('Clear search') }}
                    </a>
                @endif
            </div>
        @else
            {{-- Waterfall Grid with Infinite Scroll --}}
            <x-waterfall-grid 
                :loadMoreUrl="route('portfolio.index', array_filter(['locale' => $locale, 'search' => request('search'), 'type' => $type]))"
                :hasMore="$portfolios->hasMorePages()">
                @foreach($portfolios as $portfolio)
                    @php 
                        $translation = $portfolio->getTranslationOrFallback($locale);
                        $tagNames = $portfolio->tags
                            ->map(fn ($tag) => $tag->getTranslationOrFallback($locale)?->name)
                            ->filter()
                            ->values()
                            ->toArray();
                        $coverImage = null;
                        $allImages = [];
                        $videoUrl = null;
                        $mediaType = 'image';
                        
                        if ($portfolio->media->isNotEmpty()) {
                            $images = $portfolio->media->where('type', 'image');
                            $videos = $portfolio->media->where('type', 'video');
                            $documents = $portfolio->media->where('type', 'document');
                            
                            if ($videos->isNotEmpty()) {
                                $firstVideo = $videos->first();
                                $videoUrl = $firstVideo->getFirstAvailableSignedUrl(['preview', 'thumb']);
                                $mediaType = 'video';
                            }
                            
                            if ($images->isNotEmpty()) {
                                $firstImage = $images->first();
                                $coverImage = $firstImage->getFirstAvailableSignedUrl(['medium', 'preview', 'hd', 'thumb']);
                                $allImages = $images->toArray();
                            }
                            
                            if ($documents->isNotEmpty() && !$coverImage) {
                                $mediaType = 'pdf';
                            }
                        }
                    @endphp
                    @if($translation)
                        <x-waterfall-card 
                            :href="route('portfolio.show', ['locale' => $locale, 'slug' => $translation->slug])"
                            :image="$coverImage"
                            :images="$allImages"
                            :video="$videoUrl"
                            :title="$translation->title"
                            :excerpt="$translation->excerpt"
                            :author="$portfolio->author"
                            :likes="$portfolio->likes_count"
                            :comments="$portfolio->comments_count"
                            :tags="$tagNames"
                            :mediaType="$mediaType"
                        />
                    @endif
                @endforeach
            </x-waterfall-grid>
        @endif
    </div>
</x-app-layout>
