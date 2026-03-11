<x-app-layout :title="($category->getTranslationOrFallback($locale)?->name ?? __('Portfolio')) . ' - ' . config('app.name')">
    {{-- Category Header --}}
    @php $catTranslation = $category->getTranslationOrFallback($locale); @endphp
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 dark:from-primary-800 dark:to-primary-900 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <h1 class="text-3xl font-bold text-white mb-2">{{ $catTranslation?->name ?? __('Portfolio') }}</h1>
            @if($catTranslation?->description)
                <p class="text-primary-100 max-w-2xl mx-auto">{{ $catTranslation->description }}</p>
            @endif
            <p class="text-primary-200 mt-4">{{ $portfolios->total() }} {{ __('items') }}</p>
        </div>
    </div>

    {{-- Back to All --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <a href="{{ route('portfolio.index', ['locale' => $locale]) }}" 
           class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            {{ __('All Portfolio') }}
        </a>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
        @if($portfolios->isEmpty())
            <div class="text-center py-20">
                <svg class="w-16 h-16 mx-auto text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No portfolio items found in this category.') }}</p>
            </div>
        @else
            {{-- Waterfall Grid --}}
            <x-waterfall-grid 
                :loadMoreUrl="route('portfolio.type', ['locale' => $locale, 'type' => $catTranslation->slug])"
                :hasMore="$portfolios->hasMorePages()">
                @foreach($portfolios as $portfolio)
                    @php 
                        $translation = $portfolio->getTranslationOrFallback($locale);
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
                            :mediaType="$mediaType"
                        />
                    @endif
                @endforeach
            </x-waterfall-grid>

            {{-- Pagination --}}
            <div class="mt-12 flex justify-center">
                {{ $portfolios->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
