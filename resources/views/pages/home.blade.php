@php
    $hero = array_merge([
        'site_name' => config('app.name'),
        'description' => '',
        'avatar' => '',
        'background_image' => '',
        'light_gallery' => [],
        'dark_gallery' => [],
    ], isset($hero) && is_array($hero) ? $hero : []);
@endphp

<x-app-layout :title="$hero['site_name']">
    <section
        class="relative min-h-[72vh] md:min-h-[82vh] flex items-center justify-center overflow-hidden"
        x-data="heroBackground({
            lightImages: @js($hero['light_gallery'] ?? []),
            darkImages: @js($hero['dark_gallery'] ?? []),
            fallback: @js($hero['background_image'] ?? '')
        })"
        x-init="init()"
    >
        <div class="absolute inset-0">
            <template x-if="currentImage">
                <img :src="currentImage" alt="hero" class="w-full h-full object-cover transition-opacity duration-700" loading="eager">
            </template>
            <template x-if="!currentImage">
                <div class="w-full h-full bg-gradient-to-br from-slate-900 via-slate-700 to-slate-900"></div>
            </template>
            <div class="absolute inset-0 bg-black/45"></div>
        </div>

        <div class="relative z-10 max-w-3xl text-center px-6 py-12">
            <div class="mx-auto w-24 h-24 md:w-32 md:h-32 rounded-full overflow-hidden ring-4 ring-white/40 shadow-xl mb-6 bg-white/10 backdrop-blur">
                @if(!empty($hero['avatar']))
                    <img src="{{ $hero['avatar'] }}" alt="avatar" class="w-full h-full object-cover" loading="eager">
                @else
                    <div class="w-full h-full flex items-center justify-center text-white text-3xl font-semibold">
                        {{ mb_substr($hero['site_name'], 0, 1) }}
                    </div>
                @endif
            </div>
            <h1 class="text-3xl md:text-5xl font-bold text-white mb-4 tracking-tight">{{ $hero['site_name'] }}</h1>
            <p class="text-base md:text-xl text-slate-100/95 leading-relaxed">{{ $hero['description'] }}</p>
        </div>

        <a href="#home-about" class="absolute bottom-6 left-1/2 -translate-x-1/2 text-white/90 hover:text-white transition-colors">
            <svg class="w-7 h-7 animate-bounce" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
            </svg>
        </a>
    </section>

    <section id="home-about" class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16 scroll-mt-20">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">{{ __('About') }}</h2>
                <p class="text-sm md:text-base text-gray-500 dark:text-gray-400">{{ __('Learn more about my background, research and experience.') }}</p>
            </div>
            <a href="{{ route('profile', ['locale' => $locale]) }}" class="btn-primary whitespace-nowrap">{{ __('View All') }}</a>
        </div>

        <div class="bg-white dark:bg-gray-800 border border-gray-100 dark:border-gray-700 rounded-2xl p-6">
            @if($aboutSection && $aboutSection->getTranslationOrFallback($locale))
                @php $aboutTranslation = $aboutSection->getTranslationOrFallback($locale); @endphp
                <h3 class="text-xl font-semibold mb-2">{{ $aboutTranslation->title ?: __('About') }}</h3>
                @if(!empty($aboutTranslation->subtitle))
                    <p class="text-gray-500 dark:text-gray-400 mb-3">{{ $aboutTranslation->subtitle }}</p>
                @endif
                @if(!empty($aboutTranslation->content))
                    <div class="prose dark:prose-invert max-w-none">{!! $aboutTranslation->content !!}</div>
                @endif
            @else
                <p class="text-gray-500 dark:text-gray-400">{{ __('No profile summary yet.') }}</p>
            @endif
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-6">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">{{ __('Blog') }}</h2>
                <p class="text-sm md:text-base text-gray-500 dark:text-gray-400">{{ __('Latest notes and selected posts.') }}</p>
            </div>
            <a href="{{ route('blog.index', ['locale' => $locale]) }}" class="btn-primary whitespace-nowrap">{{ __('View All') }}</a>
        </div>

        <div class="grid md:grid-cols-3 gap-4 md:gap-6">
            @forelse($featuredPosts as $post)
                @php
                    $trans = $post->getTranslationOrFallback($locale);
                    $cover = null;
                    $img = $post->media->where('type', 'image')->first();
                    if ($img) {
                        $cover = $img->getFirstAvailableSignedUrl(['medium', 'preview', 'hd', 'thumb']);
                    }
                @endphp
                @if($trans)
                    <article class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow">
                        <a href="{{ route('blog.show', ['locale' => $locale, 'slug' => $trans->slug]) }}" class="block">
                            <div class="aspect-[16/10] bg-gray-100 dark:bg-gray-700 relative" x-data="{ loaded: false }">
                                @if($cover)
                                    <div x-show="!loaded" class="absolute inset-0 animate-pulse bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-gray-700 dark:via-gray-600 dark:to-gray-700"></div>
                                    <img src="{{ $cover }}" alt="{{ $trans->title }}" class="w-full h-full object-cover" loading="lazy" @load="loaded = true">
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900 dark:text-white line-clamp-2 mb-2">{{ $trans->title }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-3">{{ $trans->excerpt }}</p>
                                <div class="text-xs text-gray-400">{{ number_format($post->likes_count) }} {{ __('likes') }} · {{ number_format($post->comments_count) }} {{ __('comments') }}</div>
                            </div>
                        </a>
                    </article>
                @endif
            @empty
                <div class="md:col-span-3 text-center py-10 text-gray-500">{{ __('No posts found.') }}</div>
            @endforelse
        </div>
    </section>

    <section class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <div class="flex items-center justify-between gap-4 mb-6">
            <div>
                <h2 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">{{ __('Portfolio') }}</h2>
                <p class="text-sm md:text-base text-gray-500 dark:text-gray-400">{{ __('Featured projects and research outputs.') }}</p>
            </div>
            <a href="{{ route('portfolio.index', ['locale' => $locale]) }}" class="btn-primary whitespace-nowrap">{{ __('View All') }}</a>
        </div>

        <div class="grid md:grid-cols-3 gap-4 md:gap-6">
            @forelse($featuredPortfolios as $portfolio)
                @php
                    $trans = $portfolio->getTranslationOrFallback($locale);
                    $cover = null;
                    $mediaType = 'image';
                    $img = $portfolio->media->where('type', 'image')->first();
                    $video = $portfolio->media->where('type', 'video')->first();
                    $doc = $portfolio->media->where('type', 'document')->first();
                    if ($img) {
                        $cover = $img->getFirstAvailableSignedUrl(['medium', 'preview', 'hd', 'thumb']);
                    }
                    if ($video) { $mediaType = 'video'; }
                    if ($doc && !$img) { $mediaType = 'pdf'; }
                @endphp
                @if($trans)
                    <article class="bg-white dark:bg-gray-800 rounded-2xl border border-gray-100 dark:border-gray-700 overflow-hidden hover:shadow-md transition-shadow">
                        <a href="{{ route('portfolio.show', ['locale' => $locale, 'slug' => $trans->slug]) }}" class="block">
                            <div class="aspect-[16/10] bg-gray-100 dark:bg-gray-700 relative" x-data="{ loaded: false }">
                                @if($cover)
                                    <div x-show="!loaded" class="absolute inset-0 animate-pulse bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-gray-700 dark:via-gray-600 dark:to-gray-700"></div>
                                    <img src="{{ $cover }}" alt="{{ $trans->title }}" class="w-full h-full object-cover" loading="lazy" @load="loaded = true">
                                @else
                                    <div class="absolute inset-0 flex items-center justify-center text-gray-400">{{ strtoupper($mediaType) }}</div>
                                @endif
                                @if($mediaType === 'video')
                                    <span class="absolute top-3 right-3 px-2 py-1 rounded bg-black/60 text-white text-xs">{{ __('Video') }}</span>
                                @elseif($mediaType === 'pdf')
                                    <span class="absolute top-3 right-3 px-2 py-1 rounded bg-red-600/90 text-white text-xs">{{ __('PDF') }}</span>
                                @endif
                            </div>
                            <div class="p-4">
                                <h3 class="font-semibold text-gray-900 dark:text-white line-clamp-2 mb-2">{{ $trans->title }}</h3>
                                <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-3">{{ $trans->excerpt }}</p>
                                <div class="text-xs text-gray-400">{{ number_format($portfolio->likes_count) }} {{ __('likes') }} · {{ number_format($portfolio->comments_count) }} {{ __('comments') }}</div>
                            </div>
                        </a>
                    </article>
                @endif
            @empty
                <div class="md:col-span-3 text-center py-10 text-gray-500">{{ __('No portfolio items found.') }}</div>
            @endforelse
        </div>
    </section>
</x-app-layout>
