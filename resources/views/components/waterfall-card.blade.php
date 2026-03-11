@props([
    'href',
    'image' => null,
    'images' => [],
    'video' => null,
    'title' => '',
    'excerpt' => null,
    'author' => null,
    'likes' => 0,
    'comments' => 0,
    'tags' => [],
    'mediaType' => 'image',
])

<a
    href="{{ $href }}"
    {{ $attributes->merge(['class' => 'waterfall-card block bg-white dark:bg-gray-800 rounded-xl overflow-hidden shadow-sm hover:shadow-md transition-shadow break-inside-avoid mb-4']) }}
>
    {{-- Cover: image or video --}}
    <div class="aspect-[3/4] bg-gray-100 dark:bg-gray-700 relative overflow-hidden" x-data="{ loaded: false }">
        @if($video)
            <video class="w-full h-full object-cover" muted loop playsinline preload="metadata">
                <source src="{{ $video }}" type="video/mp4">
            </video>
            <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                <div class="w-14 h-14 rounded-full bg-black/50 flex items-center justify-center">
                    <svg class="w-8 h-8 text-white ml-1" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M8 5v14l11-7z"/>
                    </svg>
                </div>
            </div>
        @elseif($image)
            <div x-show="!loaded" class="absolute inset-0 animate-pulse bg-gradient-to-r from-gray-200 via-gray-100 to-gray-200 dark:from-gray-700 dark:via-gray-600 dark:to-gray-700"></div>
            <img
                src="{{ $image }}"
                alt="{{ $title }}"
                class="w-full h-full object-cover"
                loading="lazy"
                @load="loaded = true"
            >
        @else
            <div class="w-full h-full flex items-center justify-center text-gray-400 dark:text-gray-500">
                <svg class="w-16 h-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                </svg>
            </div>
        @endif
        @if($mediaType === 'pdf')
            <div class="absolute top-2 right-2 px-2 py-1 rounded bg-red-500/90 text-white text-xs font-medium">
                {{ __('PDF') }}
            </div>
        @endif
    </div>

    {{-- Content --}}
    <div class="p-3">
        <h3 class="font-semibold text-gray-900 dark:text-white line-clamp-2 mb-1">{{ $title }}</h3>
        @if($excerpt)
            <p class="text-sm text-gray-500 dark:text-gray-400 line-clamp-2 mb-2">{{ \Illuminate\Support\Str::limit(strip_tags($excerpt), 80) }}</p>
        @endif
        @if(!empty($tags))
            <div class="flex flex-wrap gap-1 mb-2">
                @foreach(array_slice($tags, 0, 2) as $tag)
                    <span class="px-2 py-0.5 bg-gray-100 dark:bg-gray-700 text-[11px] text-gray-600 dark:text-gray-300 rounded-full">#{{ $tag }}</span>
                @endforeach
            </div>
        @endif
        <div class="flex items-center justify-between text-xs text-gray-400 dark:text-gray-500">
            @if($author)
                <span class="truncate">{{ $author->name }}</span>
            @else
                <span></span>
            @endif
            <span class="flex items-center gap-3 flex-shrink-0">
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                    {{ $likes }}
                </span>
                <span class="flex items-center gap-1">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-4l-4 4v-4z"/>
                    </svg>
                    {{ $comments }}
                </span>
            </span>
        </div>
    </div>
</a>
