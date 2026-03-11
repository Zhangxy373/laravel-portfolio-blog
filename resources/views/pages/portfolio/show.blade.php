<x-app-layout 
    :title="$displayTranslation->title . ' - ' . config('app.name')"
    :description="$displayTranslation->seo_description ?? $displayTranslation->excerpt"
>
    <div class="max-w-4xl mx-auto" x-data="portfolioViewer()">
        {{-- Back Button --}}
        <div class="sticky top-0 z-40 bg-white/95 dark:bg-gray-900/95 backdrop-blur-sm border-b border-gray-100 dark:border-gray-800">
            <div class="px-4 py-3 flex items-center justify-between">
                <a href="{{ route('portfolio.index', ['locale' => $locale]) }}" 
                   class="flex items-center gap-2 text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                    <span>{{ __('Portfolio') }}</span>
                </a>
                <div class="flex items-center gap-3">
                    {{-- Like Button --}}
                    @auth
                    <button @click="toggleLike" 
                            class="flex items-center gap-1 text-gray-500 hover:text-red-500 transition-colors"
                            :class="{ 'text-red-500': liked }">
                        <svg class="w-6 h-6" :fill="liked ? 'currentColor' : 'none'" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                        </svg>
                        <span x-text="likesCount">{{ $content->likes_count }}</span>
                    </button>
                    @endauth
                    {{-- Share Button --}}
                    <button @click="share" class="text-gray-500 hover:text-primary-600 transition-colors">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Media Gallery --}}
        @php
            $images = $content->media->where('type', 'image');
            $videos = $content->media->where('type', 'video');
            $documents = $content->media->where('type', 'document');
            $pdfDocument = $documents->first(function ($doc) {
                return str_contains((string) $doc->mime_type, 'pdf') || str_ends_with(strtolower((string) $doc->original_name), '.pdf');
            });
        @endphp

        @if($images->isNotEmpty() || $videos->isNotEmpty())
        <div class="relative bg-black">
            {{-- Main Image/Video Viewer --}}
            <div class="relative aspect-[4/3] sm:aspect-[16/10]">
                @foreach($images as $index => $image)
                    @php
                        $imageUrl = $image->getFirstAvailableSignedUrl(['hd', 'medium', 'preview', 'thumb']);
                    @endphp
                    @if($imageUrl)
                    <div x-show="currentSlide === {{ $index }}" 
                         x-transition:enter="transition ease-out duration-300"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         class="absolute inset-0 flex items-center justify-center cursor-zoom-in"
                         @click="openFullscreen({{ $index }})">
                        <img src="{{ $imageUrl }}" 
                             alt="{{ $displayTranslation->title }}" 
                             class="max-w-full max-h-full object-contain">
                    </div>
                    @endif
                @endforeach

                @foreach($videos as $index => $video)
                    @php
                        $videoUrl = $video->getFirstAvailableSignedUrl(['preview', 'thumb']);
                    @endphp
                    @if($videoUrl)
                    <div x-show="currentSlide === {{ $images->count() + $index }}" class="absolute inset-0 flex items-center justify-center">
                        <video controls class="max-w-full max-h-full" preload="metadata">
                            <source src="{{ $videoUrl }}" type="{{ $video->mime_type }}">
                        </video>
                    </div>
                    @endif
                @endforeach

                {{-- Navigation Arrows --}}
                @if($images->count() + $videos->count() > 1)
                <button @click="prevSlide" 
                        class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 text-white flex items-center justify-center hover:bg-black/70 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                    </svg>
                </button>
                <button @click="nextSlide" 
                        class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 text-white flex items-center justify-center hover:bg-black/70 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                    </svg>
                </button>

                {{-- Slide Counter --}}
                <div class="absolute bottom-4 left-1/2 -translate-x-1/2 bg-black/60 text-white text-sm px-3 py-1 rounded-full">
                    <span x-text="currentSlide + 1"></span> / {{ $images->count() + $videos->count() }}
                </div>
                @endif
            </div>

            {{-- Thumbnail Strip --}}
            @if($images->count() + $videos->count() > 1)
            <div class="flex gap-2 p-4 overflow-x-auto scrollbar-hide bg-gray-900">
                @foreach($images as $index => $image)
                    @php
                        $thumbUrl = $image->getFirstAvailableSignedUrl(['thumb', 'preview', 'medium']);
                    @endphp
                    @if($thumbUrl)
                    <button @click="currentSlide = {{ $index }}"
                            class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden ring-2 transition-all"
                            :class="currentSlide === {{ $index }} ? 'ring-primary-500' : 'ring-transparent hover:ring-gray-400'">
                        <img src="{{ $thumbUrl }}" alt="" class="w-full h-full object-cover">
                    </button>
                    @endif
                @endforeach
                @foreach($videos as $index => $video)
                    <button @click="currentSlide = {{ $images->count() + $index }}"
                            class="flex-shrink-0 w-16 h-16 rounded-lg overflow-hidden ring-2 transition-all bg-gray-800 flex items-center justify-center"
                            :class="currentSlide === {{ $images->count() + $index }} ? 'ring-primary-500' : 'ring-transparent hover:ring-gray-400'">
                        <svg class="w-8 h-8 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M8 5v14l11-7z"/>
                        </svg>
                    </button>
                @endforeach
            </div>
            @endif
        </div>
        @endif

        {{-- Content Section --}}
        <div class="px-4 py-6 bg-white dark:bg-gray-900">
            {{-- Author Info --}}
            @if($content->author)
            <div class="flex items-center gap-3 mb-4">
                @if($content->author->avatar)
                    <img src="{{ $content->author->avatar }}" alt="{{ $content->author->name }}" class="w-10 h-10 rounded-full">
                @else
                    <div class="w-10 h-10 rounded-full bg-gradient-to-br from-primary-400 to-primary-600 flex items-center justify-center text-white font-medium">
                        {{ mb_substr($content->author->name, 0, 1) }}
                    </div>
                @endif
                <div>
                    <p class="font-medium text-gray-900 dark:text-white">{{ $content->author->name }}</p>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $displayTranslation->published_at?->format('Y-m-d') ?? $content->created_at->format('Y-m-d') }}
                    </p>
                </div>
            </div>
            @endif

            {{-- Title --}}
            <h1 class="text-xl font-bold text-gray-900 dark:text-white mb-4">
                {{ $displayTranslation->title }}
            </h1>

            {{-- Body Content --}}
            @if($displayTranslation->body)
            <div class="prose prose-gray dark:prose-invert max-w-none mb-6">
                {!! $displayTranslation->body !!}
            </div>
            @endif

            {{-- PDF Documents --}}
            @if($documents->isNotEmpty())
            <div class="mb-6">
                <h3 class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-3">{{ __('Documents') }}</h3>
                @if($pdfDocument)
                    <div class="mb-4 rounded-xl overflow-hidden border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800">
                        <iframe
                            src="{{ $pdfDocument->getFirstAvailableSignedUrl(['pdf']) }}"
                            class="w-full h-[420px] md:h-[560px]"
                            loading="lazy"
                            title="{{ $pdfDocument->original_name }}"
                        ></iframe>
                    </div>
                @endif
                <div class="space-y-2">
                    @foreach($documents as $doc)
                        @php
                            $docUrl = $doc->getFirstAvailableSignedUrl(['pdf']);
                        @endphp
                        @if($docUrl)
                        <a href="{{ $docUrl }}"
                           class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <div class="w-10 h-10 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center">
                                <svg class="w-5 h-5 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8l-6-6zM6 20V4h7v5h5v11H6z"/>
                                </svg>
                            </div>
                            <div class="flex-grow min-w-0">
                                <p class="font-medium text-gray-900 dark:text-white truncate">{{ $doc->original_name }}</p>
                                <p class="text-sm text-gray-500 dark:text-gray-400">{{ number_format($doc->size / 1024 / 1024, 2) }} MB</p>
                            </div>
                            <svg class="w-5 h-5 text-gray-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                            </svg>
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
            @endif

            {{-- Categories & Tags --}}
            @if($content->categories->isNotEmpty() || $content->tags->isNotEmpty())
            <div class="flex flex-wrap gap-2 mb-6">
                @foreach($content->categories as $category)
                    @php $catTranslation = $category->getTranslationOrFallback($locale); @endphp
                    @if($catTranslation)
                        <a href="{{ route('portfolio.type', ['locale' => $locale, 'type' => $catTranslation->slug]) }}"
                           class="px-3 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-sm rounded-full hover:bg-primary-200 dark:hover:bg-primary-900/50 transition-colors">
                            {{ $catTranslation->name }}
                        </a>
                    @endif
                @endforeach
                @foreach($content->tags as $tag)
                    @php $tagTranslation = $tag->getTranslationOrFallback($locale); @endphp
                    @if($tagTranslation)
                        <span class="px-3 py-1 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 text-sm rounded-full">
                            #{{ $tagTranslation->name }}
                        </span>
                    @endif
                @endforeach
            </div>
            @endif

            {{-- Stats --}}
            <div class="flex items-center gap-6 text-sm text-gray-500 dark:text-gray-400 border-t border-gray-100 dark:border-gray-800 pt-4">
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                    </svg>
                    {{ number_format($content->views_count) }} {{ __('views') }}
                </span>
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>
                    </svg>
                    <span x-text="likesCount">{{ $content->likes_count }}</span> {{ __('likes') }}
                </span>
            </div>
        </div>

        {{-- Comments Section --}}
        @if($content->approvedComments->isNotEmpty())
        <div class="px-4 py-6 bg-gray-50 dark:bg-gray-800/50">
            <h3 class="font-semibold text-gray-900 dark:text-white mb-4">
                {{ __('Comments') }} ({{ $content->approvedComments->count() }})
            </h3>
            <div class="space-y-4">
                @foreach($content->approvedComments as $comment)
                    @include('partials.comment', ['comment' => $comment, 'locale' => $locale])
                @endforeach
            </div>
        </div>
        @endif

        {{-- Related Portfolios --}}
        @if($relatedPortfolios->isNotEmpty())
        <div class="px-4 py-6 bg-white dark:bg-gray-900">
            <h3 class="font-semibold text-gray-900 dark:text-white mb-4">{{ __('Related Work') }}</h3>
            <div class="grid grid-cols-2 gap-4">
                @foreach($relatedPortfolios as $related)
                    @php 
                        $relTranslation = $related->getTranslationOrFallback($locale);
                        $relImage = null;
                        if ($related->media->isNotEmpty()) {
                            $img = $related->media->where('type', 'image')->first();
                            if ($img) {
                                $relImage = $img->getFirstAvailableSignedUrl(['thumb', 'preview', 'medium']);
                            }
                        }
                    @endphp
                    @if($relTranslation)
                    <a href="{{ route('portfolio.show', ['locale' => $locale, 'slug' => $relTranslation->slug]) }}" 
                       class="group block">
                        <div class="aspect-square bg-gray-100 dark:bg-gray-800 rounded-lg overflow-hidden mb-2">
                            @if($relImage)
                                <img src="{{ $relImage }}" alt="{{ $relTranslation->title }}" 
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                            @else
                                <div class="w-full h-full flex items-center justify-center">
                                    <svg class="w-8 h-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>
                        <p class="text-sm font-medium text-gray-900 dark:text-white line-clamp-2 group-hover:text-primary-600 dark:group-hover:text-primary-400 transition-colors">
                            {{ $relTranslation->title }}
                        </p>
                    </a>
                    @endif
                @endforeach
            </div>
        </div>
        @endif

        {{-- Fullscreen Image Viewer --}}
        <div x-show="fullscreenOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             @keydown.escape.window="fullscreenOpen = false"
             class="fixed inset-0 z-50 bg-black flex items-center justify-center">
            <button @click="fullscreenOpen = false" 
                    class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/10 text-white flex items-center justify-center hover:bg-white/20 transition-colors">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
            @foreach($images as $index => $image)
                @php
                    $fullUrl = $image->getFirstAvailableSignedUrl(['hd', 'medium', 'preview']);
                @endphp
                @if($fullUrl)
                <img x-show="currentSlide === {{ $index }}" 
                     src="{{ $fullUrl }}" 
                     alt="" 
                     class="max-w-full max-h-full object-contain">
                @endif
            @endforeach
        </div>
    </div>

    @push('scripts')
    <script>
        function portfolioViewer() {
            return {
                currentSlide: 0,
                totalSlides: {{ $images->count() + $videos->count() }},
                fullscreenOpen: false,
                liked: {{ auth()->check() && $content->likes()->where('user_id', auth()->id())->exists() ? 'true' : 'false' }},
                likesCount: {{ $content->likes_count }},

                prevSlide() {
                    this.currentSlide = this.currentSlide === 0 ? this.totalSlides - 1 : this.currentSlide - 1;
                },

                nextSlide() {
                    this.currentSlide = this.currentSlide === this.totalSlides - 1 ? 0 : this.currentSlide + 1;
                },

                openFullscreen(index) {
                    this.currentSlide = index;
                    this.fullscreenOpen = true;
                },

                async toggleLike() {
                    try {
                        const response = await fetch('{{ route("likes.toggle", ["locale" => $locale, "content" => $content->id]) }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                'Accept': 'application/json'
                            }
                        });
                        const data = await response.json();
                        this.liked = data.liked;
                        this.likesCount = data.likes_count;
                    } catch (error) {
                        console.error('Failed to toggle like:', error);
                    }
                },

                share() {
                    if (navigator.share) {
                        navigator.share({
                            title: '{{ $displayTranslation->title }}',
                            url: window.location.href
                        });
                    } else {
                        navigator.clipboard.writeText(window.location.href);
                        alert('{{ __("Link copied to clipboard!") }}');
                    }
                }
            }
        }
    </script>
    @endpush
</x-app-layout>
