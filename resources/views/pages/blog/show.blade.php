<x-app-layout 
    :title="$displayTranslation->getSeoTitle() . ' - ' . config('app.name')"
    :description="$displayTranslation->getSeoDescription()">
    
    <article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        @if($isFallback)
        <div class="mb-6 p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-lg">
            <p class="text-sm text-yellow-800 dark:text-yellow-200">
                {{ __('This content is not available in your selected language. Showing the :lang version.', ['lang' => $supportedLocales[$displayTranslation->locale]['native'] ?? $displayTranslation->locale]) }}
            </p>
        </div>
        @endif

        <header class="mb-8">
            <div class="flex items-center gap-2 mb-4">
                @foreach($content->getCompletedLocales() as $completedLocale)
                    <span class="px-2 py-1 text-xs font-medium {{ $completedLocale === $locale ? 'bg-primary-100 dark:bg-primary-900 text-primary-700 dark:text-primary-300' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400' }} rounded">
                        {{ strtoupper(explode('-', $completedLocale)[0]) }}
                    </span>
                @endforeach
            </div>

            <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">{{ $displayTranslation->title }}</h1>
            
            <div class="flex items-center text-gray-500 dark:text-gray-400 gap-4 flex-wrap">
                @if($content->author)
                    <span>{{ $content->author->name }}</span>
                @endif
                <time datetime="{{ $displayTranslation->published_at?->toISOString() }}">
                    {{ $displayTranslation->published_at?->format('M d, Y') ?? $content->created_at->format('M d, Y') }}
                </time>
                <span>{{ $content->views_count }} {{ __('views') }}</span>
            </div>
        </header>

        @if($displayTranslation->excerpt)
        <div class="mb-8 text-xl text-gray-600 dark:text-gray-300 leading-relaxed border-l-4 border-primary-500 pl-4">
            {{ $displayTranslation->excerpt }}
        </div>
        @endif

        <div class="prose prose-lg dark:prose-invert max-w-none mb-12 blog-body" id="blog-body">
            {!! $bodyHtml !!}
        </div>

        @if($content->tags->isNotEmpty())
        <div class="flex flex-wrap gap-2 mb-8">
            @foreach($content->tags as $tag)
                @php $tagTranslation = $tag->getTranslationOrFallback($locale); @endphp
                @if($tagTranslation)
                    <a href="{{ route('blog.tag', ['locale' => $locale, 'slug' => $tagTranslation->slug]) }}"
                       class="px-4 py-2 bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400 rounded-full hover:bg-gray-200 dark:hover:bg-gray-700 transition-colors">
                        #{{ $tagTranslation->name }}
                    </a>
                @endif
            @endforeach
        </div>
        @endif

        <div class="flex items-center gap-4 py-6 border-t border-b border-gray-200 dark:border-gray-700 mb-12">
            @auth
                <button onclick="toggleLike({{ $content->id }})" 
                        id="like-btn-{{ $content->id }}"
                        class="flex items-center gap-2 px-4 py-2 rounded-lg {{ auth()->user()->hasLiked($content) ? 'bg-red-100 dark:bg-red-900/30 text-red-600' : 'bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400' }} hover:opacity-80 transition-opacity">
                    <svg class="w-5 h-5" fill="{{ auth()->user()->hasLiked($content) ? 'currentColor' : 'none' }}" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <span id="like-count-{{ $content->id }}">{{ $content->likes_count }}</span>
                </button>
            @else
                <a href="{{ route('login', ['locale' => $locale]) }}" class="flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-400">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    <span>{{ $content->likes_count }}</span>
                </a>
            @endauth
            <span class="text-gray-500 dark:text-gray-400">{{ $content->comments_count }} {{ __('comments') }}</span>
        </div>

        @if($seriesContents && $seriesContents->count() > 1)
        <div class="mb-12 p-6 bg-gray-50 dark:bg-gray-800 rounded-xl">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">
                {{ __('Series') }}: {{ $content->series->first()->getTranslationOrFallback($locale)?->name }}
            </h3>
            <ol class="space-y-2">
                @foreach($seriesContents as $index => $seriesContent)
                    @php $seriesTranslation = $seriesContent->getTranslationOrFallback($locale); @endphp
                    @if($seriesTranslation)
                        <li class="flex items-center gap-2 {{ $seriesContent->id === $content->id ? 'text-primary-600 dark:text-primary-400 font-medium' : 'text-gray-600 dark:text-gray-400' }}">
                            <span class="w-6 h-6 flex items-center justify-center text-sm bg-gray-200 dark:bg-gray-700 rounded-full">{{ $index + 1 }}</span>
                            @if($seriesContent->id === $content->id)
                                <span>{{ $seriesTranslation->title }}</span>
                            @else
                                <a href="{{ route('blog.show', ['locale' => $locale, 'slug' => $seriesTranslation->slug]) }}" class="hover:text-primary-600 dark:hover:text-primary-400">
                                    {{ $seriesTranslation->title }}
                                </a>
                            @endif
                        </li>
                    @endif
                @endforeach
            </ol>
        </div>
        @endif

        <section id="comments" class="mb-12">
            <h3 class="text-2xl font-semibold text-gray-900 dark:text-white mb-6">{{ __('Comments') }} ({{ $content->comments_count }})</h3>
            
            @auth
                @if(auth()->user()->hasVerifiedEmail())
                    <form action="{{ route('comments.store', ['locale' => $locale]) }}" method="POST" class="mb-8">
                        @csrf
                        <input type="hidden" name="content_id" value="{{ $content->id }}">
                        <textarea name="body" rows="4" required minlength="2" maxlength="2000"
                                  placeholder="{{ __('Write a comment...') }}"
                                  class="w-full px-4 py-3 bg-gray-100 dark:bg-gray-800 border-0 rounded-lg focus:ring-2 focus:ring-primary-500 resize-none"></textarea>
                        <div class="mt-2 flex justify-end">
                            <button type="submit" class="px-6 py-2 bg-primary-600 text-white font-medium rounded-lg hover:bg-primary-700 transition-colors">
                                {{ __('Post Comment') }}
                            </button>
                        </div>
                    </form>
                @else
                    <div class="mb-8 p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg">
                        <p class="text-yellow-800 dark:text-yellow-200">
                            {{ __('Please verify your email to comment.') }}
                            <a href="{{ route('verification.notice', ['locale' => $locale]) }}" class="underline">{{ __('Resend verification email') }}</a>
                        </p>
                    </div>
                @endif
            @else
                <div class="mb-8 p-4 bg-gray-100 dark:bg-gray-800 rounded-lg text-center">
                    <p class="text-gray-600 dark:text-gray-400">
                        <a href="{{ route('login', ['locale' => $locale]) }}" class="text-primary-600 dark:text-primary-400 hover:underline">{{ __('Login') }}</a>
                        {{ __('to leave a comment.') }}
                    </p>
                </div>
            @endauth

            @if($content->approvedComments->isNotEmpty())
                <div class="space-y-6">
                    @foreach($content->approvedComments as $comment)
                        @include('partials.comment', ['comment' => $comment, 'locale' => $locale, 'contentId' => $content->id])
                    @endforeach
                </div>
            @else
                <p class="text-gray-500 dark:text-gray-400 text-center py-8">{{ __('No comments yet. Be the first to comment!') }}</p>
            @endif
        </section>

        @if($relatedPosts->isNotEmpty())
        <section>
            <h3 class="text-2xl font-semibold text-gray-900 dark:text-white mb-6">{{ __('Related Posts') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($relatedPosts as $related)
                    @php $relatedTranslation = $related->getTranslationOrFallback($locale); @endphp
                    @if($relatedTranslation)
                        <a href="{{ route('blog.show', ['locale' => $locale, 'slug' => $relatedTranslation->slug]) }}"
                           class="block p-6 bg-gray-50 dark:bg-gray-800 rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            <h4 class="font-semibold text-gray-900 dark:text-white mb-2">{{ $relatedTranslation->title }}</h4>
                            <p class="text-sm text-gray-500 dark:text-gray-400">
                                {{ $relatedTranslation->published_at?->format('M d, Y') ?? $related->created_at->format('M d, Y') }}
                            </p>
                        </a>
                    @endif
                @endforeach
            </div>
        </section>
        @endif
    </article>

    @push('scripts')
    {{-- KaTeX (math) and highlight.js (code) for blog body --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.css" crossorigin="anonymous">
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/katex.min.js" crossorigin="anonymous"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/katex@0.16.9/dist/contrib/auto-render.min.js" crossorigin="anonymous"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/highlight.js@11.9.0/styles/github.min.css" crossorigin="anonymous" media="(prefers-color-scheme: light)">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/highlight.js@11.9.0/styles/github-dark.min.css" crossorigin="anonymous" media="(prefers-color-scheme: dark)">
    <script src="https://cdn.jsdelivr.net/npm/highlight.js@11.9.0/build/highlight.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            var blogBody = document.getElementById('blog-body');
            if (blogBody) {
                blogBody.querySelectorAll('pre code').forEach(function(block) {
                    if (typeof hljs !== 'undefined') hljs.highlightElement(block);
                });
                if (typeof renderMathInElement !== 'undefined') {
                    renderMathInElement(blogBody, {
                        delimiters: [
                            { left: '$$', right: '$$', display: true },
                            { left: '$', right: '$', display: false }
                        ],
                        throwOnError: false
                    });
                }
            }
        });
    </script>
    <script>
        async function toggleLike(contentId) {
            try {
                const response = await fetch(`/{{ $locale }}/likes/${contentId}`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        'Accept': 'application/json'
                    }
                });
                const data = await response.json();
                
                const btn = document.getElementById(`like-btn-${contentId}`);
                const count = document.getElementById(`like-count-${contentId}`);
                
                count.textContent = data.count;
                
                if (data.liked) {
                    btn.classList.remove('bg-gray-100', 'dark:bg-gray-800', 'text-gray-600');
                    btn.classList.add('bg-red-100', 'dark:bg-red-900/30', 'text-red-600');
                    btn.querySelector('svg').setAttribute('fill', 'currentColor');
                } else {
                    btn.classList.add('bg-gray-100', 'dark:bg-gray-800', 'text-gray-600');
                    btn.classList.remove('bg-red-100', 'dark:bg-red-900/30', 'text-red-600');
                    btn.querySelector('svg').setAttribute('fill', 'none');
                }
            } catch (e) {
                console.error('Error toggling like:', e);
            }
        }
    </script>
    @endpush
</x-app-layout>
