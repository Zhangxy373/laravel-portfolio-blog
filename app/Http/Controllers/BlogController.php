<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentI18n;
use App\Models\Series;
use App\Models\Tag;
use App\Models\TagI18n;
use App\Models\CategoryI18n;
use App\Models\SeriesI18n;
use Illuminate\Http\Request;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;

class BlogController extends Controller
{
    public function index(Request $request, string $locale)
    {
        $query = Content::with(['translations', 'categories.translations', 'tags.translations', 'author', 'media.variants'])
            ->ofType('post')
            ->published()
            ->public();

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

        if ($request->has('category')) {
            $categorySlug = $request->input('category');
            $query->whereHas('categories.translations', function ($q) use ($categorySlug, $locale) {
                $q->where('locale', $locale)->where('slug', $categorySlug);
            });
        }

        $posts = $query->latest()
            ->paginate(12)
            ->withQueryString();

        if ($request->ajax()) {
            $html = '';
            foreach ($posts as $post) {
                $html .= view('components.waterfall-card-item', [
                    'post' => $post,
                    'locale' => $locale,
                    'type' => 'blog'
                ])->render();
            }
            return response()->json([
                'html' => $html,
                'hasMore' => $posts->hasMorePages(),
            ]);
        }

        $categories = Category::with('translations')
            ->withCount(['contents' => function ($q) {
                $q->ofType('post')->published()->public();
            }])
            ->orderBy('sort_order')
            ->get();

        $tags = Tag::with('translations')
            ->withCount(['contents' => function ($q) {
                $q->ofType('post')->published()->public();
            }])
            ->get();

        return view('pages.blog.index', compact('locale', 'posts', 'categories', 'tags'));
    }

    public function show(string $locale, string $slug)
    {
        $translation = ContentI18n::with('content')
            ->where('slug', $slug)
            ->whereHas('content', fn ($q) => $q->where('type', 'post'))
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $content = $translation->content;
        
        if (!$content || $content->type !== 'post') {
            abort(404);
        }

        $content->load([
            'translations',
            'categories.translations',
            'tags.translations',
            'series.translations',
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

        $relatedPosts = Content::with('translations')
            ->ofType('post')
            ->published()
            ->public()
            ->where('id', '!=', $content->id)
            ->whereHas('tags', function ($q) use ($content) {
                $q->whereIn('tags.id', $content->tags->pluck('id'));
            })
            ->latest()
            ->take(4)
            ->get();

        $seriesContents = null;
        if ($content->series->isNotEmpty()) {
            $seriesContents = $content->series->first()
                ->contents()
                ->with('translations')
                ->published()
                ->public()
                ->get();
        }

        $bodyHtml = $displayTranslation->body ?? '';
        if (($displayTranslation->body_format ?? 'html') === 'markdown') {
            try {
                $config = ['html_input' => 'strip', 'allow_unsafe_links' => false];
                $environment = new Environment($config);
                $environment->addExtension(new CommonMarkCoreExtension());
                $environment->addExtension(new TableExtension());
                $converter = new MarkdownConverter($environment);
                $bodyHtml = $converter->convert($bodyHtml)->getContent();
            } catch (\Throwable $e) {
                $bodyHtml = '<p>' . e($displayTranslation->body) . '</p>';
            }
        }

        return view('pages.blog.show', compact(
            'locale',
            'content',
            'displayTranslation',
            'isFallback',
            'relatedPosts',
            'seriesContents',
            'bodyHtml'
        ));
    }

    public function tag(string $locale, string $slug)
    {
        $tagTranslation = TagI18n::with('tag')
            ->where(function ($query) use ($locale, $slug) {
                $query->where([
                    'locale' => $locale,
                    'slug' => $slug,
                ])->orWhere('slug', $slug);
            })
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $tag = $tagTranslation->tag;
        $tag->load('translations');

        $posts = $tag->contents()
            ->with(['translations', 'author', 'media.variants'])
            ->ofType('post')
            ->published()
            ->public()
            ->latest()
            ->paginate(12);

        return view('pages.blog.tag', compact('locale', 'tag', 'posts'));
    }

    public function category(string $locale, string $slug)
    {
        $categoryTranslation = CategoryI18n::with('category')
            ->where(function ($query) use ($locale, $slug) {
                $query->where([
                    'locale' => $locale,
                    'slug' => $slug,
                ])->orWhere('slug', $slug);
            })
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $category = $categoryTranslation->category;
        $category->load('translations');

        $posts = $category->contents()
            ->with(['translations', 'author', 'media.variants'])
            ->ofType('post')
            ->published()
            ->public()
            ->latest()
            ->paginate(12);

        return view('pages.blog.category', compact('locale', 'category', 'posts'));
    }

    public function series(string $locale, string $slug)
    {
        $seriesTranslation = SeriesI18n::with('series')
            ->where(function ($query) use ($locale, $slug) {
                $query->where([
                    'locale' => $locale,
                    'slug' => $slug,
                ])->orWhere('slug', $slug);
            })
            ->orderByRaw('CASE WHEN locale = ? THEN 0 ELSE 1 END', [$locale])
            ->firstOrFail();

        $series = $seriesTranslation->series;
        $series->load('translations');

        $posts = $series->contents()
            ->with(['translations', 'author', 'media.variants'])
            ->published()
            ->public()
            ->get();

        return view('pages.blog.series', compact('locale', 'series', 'posts'));
    }
}
