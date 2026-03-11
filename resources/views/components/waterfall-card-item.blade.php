@php
    $translation = $post->getTranslationOrFallback($locale);
    $tagNames = $post->tags
        ->map(fn ($tag) => $tag->getTranslationOrFallback($locale)?->name)
        ->filter()
        ->values()
        ->toArray();
    $coverImage = null;
    $allImages = [];
    $videoUrl = null;
    $mediaType = 'image';
    
    if ($post->media->isNotEmpty()) {
        $images = $post->media->where('type', 'image');
        $videos = $post->media->where('type', 'video');
        $documents = $post->media->where('type', 'document');
        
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
    
    $routeName = $type === 'portfolio' ? 'portfolio.show' : 'blog.show';
@endphp

@if($translation)
<x-waterfall-card 
    :href="route($routeName, ['locale' => $locale, 'slug' => $translation->slug])"
    :image="$coverImage"
    :images="$allImages"
    :video="$videoUrl"
    :title="$translation->title"
    :excerpt="$translation->excerpt"
    :author="$post->author"
    :likes="$post->likes_count"
    :comments="$post->comments_count"
    :tags="$tagNames"
    :mediaType="$mediaType"
/>
@endif
