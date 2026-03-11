<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $locale = strtolower((string) $request->query('locale', app()->getLocale()));
        $type = $request->query('type');
        $perPage = min(max((int) $request->query('per_page', 12), 1), 50);

        $query = Content::query()
            ->with(['translations', 'media.variants'])
            ->published()
            ->public();

        if (in_array($type, ['post', 'portfolio', 'page'], true)) {
            $query->ofType($type);
        }

        $items = $query->latest()->paginate($perPage);

        $items->getCollection()->transform(function (Content $content) use ($locale) {
            $translation = $content->getTranslationOrFallback($locale);
            return [
                'id' => $content->id,
                'type' => $content->type,
                'visibility' => $content->visibility,
                'featured' => (bool) $content->featured,
                'pinned' => (bool) $content->pinned,
                'views_count' => (int) $content->views_count,
                'likes_count' => (int) $content->likes_count,
                'comments_count' => (int) $content->comments_count,
                'translation' => $translation ? [
                    'locale' => $translation->locale,
                    'slug' => $translation->slug,
                    'title' => $translation->title,
                    'excerpt' => $translation->excerpt,
                ] : null,
                'updated_at' => $content->updated_at,
            ];
        });

        return response()->json($items);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $locale = strtolower((string) $request->query('locale', app()->getLocale()));

        $content = Content::query()
            ->with(['translations', 'media.variants', 'categories.translations', 'tags.translations'])
            ->published()
            ->public()
            ->findOrFail($id);

        $translation = $content->getTranslationOrFallback($locale);

        return response()->json([
            'id' => $content->id,
            'type' => $content->type,
            'visibility' => $content->visibility,
            'featured' => (bool) $content->featured,
            'pinned' => (bool) $content->pinned,
            'views_count' => (int) $content->views_count,
            'likes_count' => (int) $content->likes_count,
            'comments_count' => (int) $content->comments_count,
            'translation' => $translation ? [
                'locale' => $translation->locale,
                'slug' => $translation->slug,
                'title' => $translation->title,
                'excerpt' => $translation->excerpt,
                'body' => $translation->body,
                'body_format' => $translation->body_format ?? 'html',
            ] : null,
            'updated_at' => $content->updated_at,
        ]);
    }
}

