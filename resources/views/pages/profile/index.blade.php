<x-app-layout :title="__('About') . ' - ' . config('app.name')">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-10">
        <section class="bg-gradient-to-br from-slate-50 to-white dark:from-gray-900 dark:to-gray-800 rounded-3xl p-6 md:p-10 border border-slate-200/60 dark:border-gray-700">
            <div class="flex flex-col md:flex-row gap-8 items-start">
                <div class="w-28 h-28 md:w-36 md:h-36 rounded-full overflow-hidden bg-gray-200 dark:bg-gray-700 flex-shrink-0">
                    @if(!empty($profileBasics['avatar']))
                        <img src="{{ $profileBasics['avatar'] }}" alt="{{ $profileBasics['name'] }}" class="w-full h-full object-cover" loading="lazy">
                    @else
                        <div class="w-full h-full flex items-center justify-center text-4xl text-gray-500">
                            {{ mb_substr($profileBasics['name'] ?: config('app.name'), 0, 1) }}
                        </div>
                    @endif
                </div>
                <div class="flex-grow space-y-3">
                    <h1 class="text-3xl md:text-4xl font-bold text-gray-900 dark:text-white">
                        {{ $profileBasics['name'] ?: config('app.name') }}
                    </h1>
                    @if(!empty($profileBasics['headline']))
                        <p class="text-lg text-gray-600 dark:text-gray-300">{{ $profileBasics['headline'] }}</p>
                    @endif
                    @if(!empty($profileBasics['education']))
                        <p class="text-gray-600 dark:text-gray-300">
                            <span class="font-medium text-gray-800 dark:text-gray-200">{{ __('Education') }}:</span>
                            {{ $profileBasics['education'] }}
                        </p>
                    @endif
                    <div class="flex flex-wrap gap-2 pt-2">
                        @if(!empty($contacts['email']))
                            <a href="mailto:{{ $contacts['email'] }}" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">{{ __('Email') }}</a>
                        @endif
                        @if(!empty($contacts['github']))
                            <a href="{{ $contacts['github'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">GitHub</a>
                        @endif
                        @if(!empty($contacts['google_scholar']))
                            <a href="{{ $contacts['google_scholar'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">Google Scholar</a>
                        @endif
                        @if(!empty($contacts['xiaohongshu']))
                            <a href="{{ $contacts['xiaohongshu'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">{{ __('Xiaohongshu') }}</a>
                        @endif
                        @if(!empty($contacts['bilibili']))
                            <a href="{{ $contacts['bilibili'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">Bilibili</a>
                        @endif
                        @if(!empty($contacts['wechat']))
                            <span class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm">{{ __('WeChat') }}: {{ $contacts['wechat'] }}</span>
                        @endif
                        @if(!empty($contacts['youtube']))
                            <a href="{{ $contacts['youtube'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">YouTube</a>
                        @endif
                        @if(!empty($contacts['zhihu']))
                            <a href="{{ $contacts['zhihu'] }}" target="_blank" rel="noopener" class="px-3 py-1.5 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-600 rounded-full text-sm hover:border-primary-500 transition-colors">{{ __('Zhihu') }}</a>
                        @endif
                    </div>
                </div>
                <div class="w-full md:w-auto">
                    <a href="{{ route('profile.resume.export', ['locale' => $locale]) }}" class="inline-flex items-center justify-center px-5 py-3 bg-primary-600 text-white rounded-xl hover:bg-primary-700 transition-colors w-full md:w-auto">
                        {{ __('Export Resume') }}
                    </a>
                </div>
            </div>
            @if(!empty($profileBasics['statement']))
                <div class="mt-6 p-5 rounded-2xl bg-white/80 dark:bg-gray-800/80 border border-slate-200 dark:border-gray-700">
                    <h2 class="font-semibold mb-2">{{ __('Personal Statement') }}</h2>
                    <p class="text-gray-700 dark:text-gray-300 leading-relaxed">{{ $profileBasics['statement'] }}</p>
                </div>
            @endif
        </section>

        @forelse($sections as $section)
            @php
                $sectionTranslation = $section->getTranslationOrFallback($locale);
            @endphp
            @if($sectionTranslation)
                <section class="bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700">
                    <h2 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white mb-1">
                        {{ $sectionTranslation->title ?: ucfirst($section->section_type) }}
                    </h2>
                    @if(!empty($sectionTranslation->subtitle))
                        <p class="text-gray-500 dark:text-gray-400 mb-4">{{ $sectionTranslation->subtitle }}</p>
                    @endif
                    @if(!empty($sectionTranslation->content))
                        <div class="prose dark:prose-invert max-w-none mb-5">{!! $sectionTranslation->content !!}</div>
                    @endif

                    <div class="space-y-4">
                        @foreach($section->items->where('visible', true) as $item)
                            @php
                                $itemTranslation = $item->getTranslationOrFallback($locale);
                            @endphp
                            @if($itemTranslation)
                                <article class="rounded-xl border border-gray-100 dark:border-gray-700 p-4">
                                    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-1 mb-1">
                                        <h3 class="font-semibold text-gray-900 dark:text-white">{{ $itemTranslation->title }}</h3>
                                        @if($item->getDateRange())
                                            <span class="text-sm text-gray-500 dark:text-gray-400">{{ $item->getDateRange() }}</span>
                                        @endif
                                    </div>
                                    @if($itemTranslation->organization || $itemTranslation->location)
                                        <p class="text-sm text-gray-500 dark:text-gray-400">
                                            {{ $itemTranslation->organization }}{{ $itemTranslation->location ? ' · ' . $itemTranslation->location : '' }}
                                        </p>
                                    @endif
                                    @if(!empty($itemTranslation->description))
                                        <p class="mt-2 text-gray-700 dark:text-gray-300 leading-relaxed">{{ $itemTranslation->description }}</p>
                                    @endif
                                </article>
                            @endif
                        @endforeach
                    </div>
                </section>
            @endif
        @empty
            <section class="bg-white dark:bg-gray-800 rounded-2xl p-6 border border-gray-100 dark:border-gray-700">
                <p class="text-gray-500 dark:text-gray-400">{{ __('No profile summary yet.') }}</p>
            </section>
        @endforelse

        @if($featuredPosts->isNotEmpty())
            <section>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold">{{ __('Blog') }}</h2>
                    <a href="{{ route('blog.index', ['locale' => $locale]) }}" class="text-sm text-primary-600 hover:underline">{{ __('View All') }}</a>
                </div>
                <div class="grid md:grid-cols-3 gap-4">
                    @foreach($featuredPosts as $post)
                        @php $trans = $post->getTranslationOrFallback($locale); @endphp
                        @if($trans)
                            <a href="{{ route('blog.show', ['locale' => $locale, 'slug' => $trans->slug]) }}" class="block bg-white dark:bg-gray-800 p-4 rounded-xl border border-gray-100 dark:border-gray-700 hover:border-primary-500/40 transition-colors">
                                <h3 class="font-semibold line-clamp-2 mb-2">{{ $trans->title }}</h3>
                                <p class="text-sm text-gray-500 line-clamp-2 mb-2">{{ $trans->excerpt }}</p>
                                <p class="text-xs text-gray-400">{{ number_format($post->likes_count) }} {{ __('likes') }} · {{ number_format($post->comments_count) }} {{ __('comments') }}</p>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif

        @if($featuredPortfolios->isNotEmpty())
            <section>
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-xl font-bold">{{ __('Portfolio') }}</h2>
                    <a href="{{ route('portfolio.index', ['locale' => $locale]) }}" class="text-sm text-primary-600 hover:underline">{{ __('View All') }}</a>
                </div>
                <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    @foreach($featuredPortfolios as $portfolio)
                        @php
                            $trans = $portfolio->getTranslationOrFallback($locale);
                            $cover = null;
                            $media = $portfolio->media->where('type', 'image')->first();
                            if ($media) {
                                $cover = $media->getFirstAvailableSignedUrl(['thumb', 'preview', 'medium']);
                            }
                        @endphp
                        @if($trans)
                            <a href="{{ route('portfolio.show', ['locale' => $locale, 'slug' => $trans->slug]) }}" class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden hover:border-primary-500/40 transition-colors">
                                <div class="aspect-[4/3] bg-gray-100 dark:bg-gray-700" x-data="{ loaded: false }">
                                    @if($cover)
                                        <div x-show="!loaded" class="w-full h-full animate-pulse bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-gray-700 dark:via-gray-600 dark:to-gray-700"></div>
                                        <img src="{{ $cover }}" alt="{{ $trans->title }}" class="w-full h-full object-cover" loading="lazy" @load="loaded = true">
                                    @endif
                                </div>
                                <div class="p-3">
                                    <h3 class="font-medium line-clamp-2 mb-1">{{ $trans->title }}</h3>
                                    <p class="text-xs text-gray-400">{{ number_format($portfolio->likes_count) }} {{ __('likes') }} · {{ number_format($portfolio->comments_count) }} {{ __('comments') }}</p>
                                </div>
                            </a>
                        @endif
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
