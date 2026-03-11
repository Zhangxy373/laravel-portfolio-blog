<x-app-layout
    :title="($category->getTranslationOrFallback($locale)?->name ?? __('Category')) . ' - ' . __('Blog') . ' - ' . config('app.name')"
    robots="index,follow">
    {{-- Category Header --}}
    @php $catTranslation = $category->getTranslationOrFallback($locale); @endphp
    <div class="bg-gradient-to-r from-primary-600 to-primary-800 dark:from-primary-800 dark:to-primary-900 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-full mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">{{ $catTranslation?->name ?? __('Category') }}</h1>
            @if($catTranslation?->description)
                <p class="text-primary-100 max-w-2xl mx-auto mb-2">{{ $catTranslation->description }}</p>
            @endif
            <p class="text-primary-200">{{ $posts->total() }} {{ __('posts') }}</p>
        </div>
    </div>

    {{-- Back to Blog --}}
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4">
        <a href="{{ route('blog.index', ['locale' => $locale]) }}" 
           class="inline-flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
            </svg>
            {{ __('All Posts') }}
        </a>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pb-12">
        @if($posts->isEmpty())
            <div class="text-center py-20">
                <svg class="w-16 h-16 mx-auto text-gray-300 dark:text-gray-600 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No posts found in this category.') }}</p>
            </div>
        @else
            {{-- Waterfall Grid --}}
            <x-waterfall-grid>
                @foreach($posts as $post)
                    @php 
                        $translation = $post->getTranslationOrFallback($locale);
                        $coverImage = null;
                        $allImages = [];
                        
                        if ($post->media && $post->media->isNotEmpty()) {
                            $images = $post->media->where('type', 'image');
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
                            :title="$translation->title"
                            :excerpt="$translation->excerpt"
                            :author="$post->author"
                            :likes="$post->likes_count ?? 0"
                            :comments="$post->comments_count ?? 0"
                        />
                    @endif
                @endforeach
            </x-waterfall-grid>

            {{-- Pagination --}}
            <div class="mt-12 flex justify-center">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
