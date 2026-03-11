<x-app-layout :title="__('Blog') . ' - ' . config('app.name')">
    {{-- Search and Filter Bar (Xiaohongshu style) --}}
    @php
        $filterItems = [
            ['label' => __('All'), 'url' => route('blog.index', ['locale' => $locale]), 'active' => true],
        ];
        foreach ($categories as $category) {
            $catTranslation = $category->getTranslationOrFallback($locale);
            if ($catTranslation) {
                $filterItems[] = [
                    'label' => $catTranslation->name,
                    'url' => route('blog.category', ['locale' => $locale, 'slug' => $catTranslation->slug]),
                    'active' => false,
                ];
            }
        }
        foreach ($tags as $tag) {
            $tagTranslation = $tag->getTranslationOrFallback($locale);
            if ($tagTranslation) {
                $filterItems[] = [
                    'label' => '#' . $tagTranslation->name,
                    'url' => route('blog.tag', ['locale' => $locale, 'slug' => $tagTranslation->slug]),
                    'active' => false,
                ];
            }
        }
    @endphp
    <x-search-filter-bar
        :action="route('blog.index', ['locale' => $locale])"
        :placeholder="__('Search posts...')"
        :locale="$locale"
        :showAllLabel="__('All')"
        :filterItems="$filterItems"
        search-name="search"
    />

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        @if($posts->isEmpty())
            <div class="text-center py-20">
                <svg class="w-16 h-16 mx-auto text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No posts found.') }}</p>
                @if(request('search') || request('category') || request('tag'))
                    <a href="{{ route('blog.index', ['locale' => $locale]) }}"
                       class="inline-block mt-4 text-primary-600 dark:text-primary-400 hover:underline">
                        {{ __('Clear filters') }}
                    </a>
                @endif
            </div>
        @else
            <x-waterfall-grid
                :loadMoreUrl="route('blog.index', array_filter(['locale' => $locale, 'search' => request('search')]))"
                :hasMore="$posts->hasMorePages()"
            >
                @foreach($posts as $post)
                    @php
                        $translation = $post->getTranslationOrFallback($locale);
                        $tagNames = $post->tags
                            ->map(fn ($tag) => $tag->getTranslationOrFallback($locale)?->name)
                            ->filter()
                            ->values()
                            ->toArray();
                        $coverImage = null;
                        $allImages = [];
                        $videoUrl = null;
                        $mediaType = 'image';
                        if ($post->media->isNotEmpty()) {
                            $images = $post->media->where('type', 'image');
                            $videos = $post->media->where('type', 'video');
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
                        }
                    @endphp
                    @if($translation)
                        <x-waterfall-card
                            :href="route('blog.show', ['locale' => $locale, 'slug' => $translation->slug])"
                            :image="$coverImage"
                            :images="$allImages"
                            :video="$videoUrl"
                            :title="$translation->title"
                            :excerpt="$translation->excerpt"
                            :author="$post->author"
                            :likes="$post->likes_count"
                            :comments="$post->comments_count"
                            :tags="$tagNames"
                            :mediaType="$mediaType"
                        />
                    @endif
                @endforeach
            </x-waterfall-grid>

            @if(!request()->ajax())
                <div class="mt-12 flex justify-center">
                    {{ $posts->links() }}
                </div>
            @endif
        @endif
    </div>
</x-app-layout>
