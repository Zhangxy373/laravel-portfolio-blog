<?php

namespace App\Http\Controllers;

use App\Models\CategoryI18n;
use App\Models\Content;
use App\Models\ContentI18n;
use Illuminate\Http\Request;

class PortfolioController extends Controller
{
    public function index(Request $request, string $locale)
    {
        $query = Content::with(['translations', 'categories.translations', 'tags.translations', 'media.variants', 'author'])
            ->ofType('portfolio')
            ->published()
            ->public();

        $type = $request->input('type');
        if ($type) {
            $query->whereHas('categories.translations', function ($q) use ($type, $locale) {
                $q->where('locale', $locale)->where('slug', $type);
            });
        }

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->whereHas('translations', function ($q) use ($search, $locale) {
                $q->where('locale', $locale)
                    ->where(function ($q2) use ($search) {
                        $q2->where('title', 'like', "%{$search}%")
                            ->orWhere('body', 'like', "%{$search}%");
                    });
            });
        }

        $portfolios = $query->latest()
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            $html = '';
            foreach ($portfolios as $portfolio) {
                $html .= view('components.waterfall-card-item', [
                    'post' => $portfolio,
                    'locale' => $locale,
                    'type' => 'portfolio'
                ])->render();
            }
            return response()->json([
                'html' => $html,
                'hasMore' => $portfolios->hasMorePages(),
            ]);
        }

        $categories = \App\Models\Category::with('translations')
            ->withCount(['contents' => function ($q) {
                $q->ofType('portfolio')->published()->public();
            }])
            ->orderBy('sort_order')
            ->get();

        return view('pages.portfolio.index', compact('locale', 'portfolios', 'categories', 'type'));
    }

    public function show(string $locale, string $slug)
    {
        $translation = ContentI18n::with('content')
            ->where('slug', $slug)
            ->whereHas('content', fn ($q) => $q->where('type', 'portfolio'))
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $content = $translation->content;
        
        if (!$content || $content->type !== 'portfolio') {
            abort(404);
        }

        $content->load([
            'translations',
            'categories.translations',
            'tags.translations',
            'media.variants',
            'author',
            'approvedComments' => function ($q) {
                $q->with('user', 'approvedReplies.user')->whereNull('parent_id');
            }
        ]);

        $isFallback = false;
        $displayTranslation = $content->translation($locale);
        
        if (!$displayTranslation || !$displayTranslation->isPublished()) {
            $displayTranslation = $content->getTranslationOrFallback($locale);
            $isFallback = $displayTranslation && $displayTranslation->locale !== $locale;
        }

        if (!$displayTranslation) {
            abort(404);
        }

        if ($content->visibility !== 'public') {
            if ($content->visibility === 'login' && !auth()->check()) {
                return redirect()->route('login', ['locale' => $locale]);
            }
            if ($content->visibility === 'private' && (!auth()->check() || !auth()->user()->isEditor())) {
                abort(403);
            }
        }

        $content->incrementViews();

        $relatedPortfolios = Content::with(['translations', 'media.variants'])
            ->ofType('portfolio')
            ->published()
            ->public()
            ->where('id', '!=', $content->id)
            ->whereHas('categories', function ($q) use ($content) {
                $q->whereIn('categories.id', $content->categories->pluck('id'));
            })
            ->latest()
            ->take(4)
            ->get();

        return view('pages.portfolio.show', compact(
            'locale',
            'content',
            'displayTranslation',
            'isFallback',
            'relatedPortfolios'
        ));
    }

    public function type(string $locale, string $type)
    {
        $categoryTranslation = CategoryI18n::with('category')
            ->where(function ($query) use ($locale, $type) {
                $query->where([
                    'locale' => $locale,
                    'slug' => $type,
                ])->orWhere('slug', $type);
            })
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $category = $categoryTranslation->category;
        $category->load('translations');

        $portfolios = $category->contents()
            ->with(['translations', 'media.variants'])
            ->ofType('portfolio')
            ->published()
            ->public()
            ->latest()
            ->paginate(12);

        return view('pages.portfolio.type', compact('locale', 'category', 'portfolios'));
    }
}
