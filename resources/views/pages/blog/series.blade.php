<x-app-layout :title="($series->getTranslationOrFallback($locale)?->name ?? __('Series')) . ' - ' . __('Blog') . ' - ' . config('app.name')">
    {{-- Series Header --}}
    @php $seriesTranslation = $series->getTranslationOrFallback($locale); @endphp
    <div class="bg-gradient-to-r from-indigo-600 to-purple-700 dark:from-indigo-800 dark:to-purple-900 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
            <div class="inline-flex items-center justify-center w-16 h-16 bg-white/10 rounded-full mb-4">
                <svg class="w-8 h-8 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
                </svg>
            </div>
            <p class="text-indigo-200 text-sm mb-2">{{ __('Series') }}</p>
            <h1 class="text-3xl font-bold text-white mb-2">{{ $seriesTranslation?->name ?? __('Series') }}</h1>
            @if($seriesTranslation?->description)
                <p class="text-indigo-100 max-w-2xl mx-auto mb-2">{{ $seriesTranslation->description }}</p>
            @endif
            <p class="text-indigo-200">{{ $posts->count() }} {{ __('posts in this series') }}</p>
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
                <p class="text-gray-500 dark:text-gray-400 text-lg">{{ __('No posts found in this series.') }}</p>
            </div>
        @else
            {{-- Series Posts List (Ordered) --}}
            <div class="space-y-6">
                @foreach($posts as $index => $post)
                    @php 
                        $translation = $post->getTranslationOrFallback($locale);
                        $coverImage = null;
                        
                        if ($post->media && $post->media->isNotEmpty()) {
                            $images = $post->media->where('type', 'image');
                            if ($images->isNotEmpty()) {
                                $firstImage = $images->first();
                                $coverImage = $firstImage->getFirstAvailableSignedUrl(['thumb', 'preview', 'medium']);
                            }
                        }
                    @endphp
                    @if($translation)
                        <a href="{{ route('blog.show', ['locale' => $locale, 'slug' => $translation->slug]) }}"
                           class="flex gap-4 p-4 bg-white dark:bg-gray-800 rounded-xl shadow-sm hover:shadow-md transition-all group">
                            <div class="flex-shrink-0 w-12 h-12 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold text-lg">
                                {{ $index + 1 }}
                            </div>
                            @if($coverImage)
                                <div class="flex-shrink-0 w-20 h-20 rounded-lg overflow-hidden">
                                    <img src="{{ $coverImage }}" alt="{{ $translation->title }}" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                </div>
                            @endif
                            <div class="flex-grow min-w-0">
                                <h3 class="font-semibold text-gray-900 dark:text-white group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors line-clamp-1">
                                    {{ $translation->title }}
                                </h3>
                                @if($translation->excerpt)
                                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1 line-clamp-2">{{ $translation->excerpt }}</p>
                                @endif
                                <div class="flex items-center gap-4 mt-2 text-xs text-gray-500 dark:text-gray-400">
                                    @if($translation->published_at)
                                        <span>{{ $translation->published_at->format('Y-m-d') }}</span>
                                    @endif
                                    <span class="flex items-center gap-1">
                                        <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                                        </svg>
                                        {{ $post->likes_count ?? 0 }}
                                    </span>
                                </div>
                            </div>
                            <div class="flex-shrink-0 self-center">
                                <svg class="w-5 h-5 text-gray-400 group-hover:text-primary-600 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                </svg>
                            </div>
                        </a>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
