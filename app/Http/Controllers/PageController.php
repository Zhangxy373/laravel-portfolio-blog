<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ContentI18n;

class PageController extends Controller
{
    public function show(string $locale, string $slug)
    {
        $translation = ContentI18n::with('content')
            ->where('slug', $slug)
            ->whereHas('content', fn ($q) => $q->where('type', 'page'))
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $content = $translation->content;
        
        if (!$content || $content->type !== 'page') {
            abort(404);
        }

        $content->load('translations');

        $isFallback = false;
        $displayTranslation = $content->translation($locale);
        
        if (!$displayTranslation || !$displayTranslation->isPublished()) {
            $displayTranslation = $content->getTranslationOrFallback($locale);
            $isFallback = $displayTranslation && $displayTranslation->locale !== $locale;
        }

        if (!$displayTranslation) {
            abort(404);
        }

        return view('pages.page.show', compact(
            'locale',
            'content',
            'displayTranslation',
            'isFallback'
        ));
    }
}
