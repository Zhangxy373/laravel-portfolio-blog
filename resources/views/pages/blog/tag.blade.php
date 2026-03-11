<x-app-layout :title="($tag->getTranslationOrFallback($locale)?->name ?? __('Tag')) . ' - ' . __('Blog') . ' - ' . config('app.name')">
    {{-- Tag Header --}}
    @php $tagTranslation = $tag->getTranslationOrFallback($locale); @endphp
    <div class="bg-gradient-to-r from-gray-800 to-gray-900 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-full mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"/>
                </svg>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">#{{ $tagTranslation?->name ?? __('Tag') }}</h1>
            <p class="text-gray-300">{{ $posts->total() }} {{ __('posts') }}</p>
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
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No posts found with this tag.') }}</p>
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
