<x-app-layout
    :title="$displayTranslation->getSeoTitle() . ' - ' . config('app.name')"
    :description="$displayTranslation->getSeoDescription()"
>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
        @if($isFallback)
            <div class="mb-6 p-4 rounded-xl bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 text-yellow-800 dark:text-yellow-200">
                {{ __('This content is not available in your selected language. Showing the :lang version.', ['lang' => $supportedLocales[$displayTranslation->locale]['native'] ?? $displayTranslation->locale]) }}
            </div>
        @endif

        <article class="prose prose-lg dark:prose-invert max-w-none">
            <h1>{{ $displayTranslation->title }}</h1>
            {!! $displayTranslation->body !!}
        </article>
    </div>
</x-app-layout>

