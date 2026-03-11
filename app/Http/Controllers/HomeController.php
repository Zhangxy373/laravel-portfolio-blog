<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ProfileSection;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function index(Request $request, string $locale)
    {
        $featuredPosts = Content::with(['translations', 'media.variants', 'author', 'tags.translations'])
            ->ofType('post')
            ->published()
            ->public()
            ->latest()
            ->take(3)
            ->get();

        $featuredPortfolios = Content::with(['translations', 'categories.translations', 'media.variants', 'author', 'tags.translations'])
            ->ofType('portfolio')
            ->published()
            ->public()
            ->latest()
            ->take(3)
            ->get();

        $aboutSection = ProfileSection::with(['translations', 'items.translations'])
            ->visible()
            ->ordered()
            ->first();

        $settings = Setting::getGroup('site');
        $setting = static fn (string $key, mixed $default = null): mixed => $settings[$key] ?? Setting::get($key, $default);

        $localeKey = str_replace('-', '_', $locale);
        $singleBackground = (string) $setting('home_hero_background', '');
        $lightGallery = $this->normalizeGallery($setting('home_hero_background_light_gallery', []));
        $darkGallery = $this->normalizeGallery($setting('home_hero_background_dark_gallery', []));

        if (empty($lightGallery) && $singleBackground !== '') {
            $lightGallery = [$singleBackground];
        }

        if (empty($darkGallery) && $singleBackground !== '') {
            $darkGallery = [$singleBackground];
        }

        $hero = [
            'background_image' => $singleBackground,
            'light_gallery' => $lightGallery,
            'dark_gallery' => $darkGallery,
            'avatar' => $setting('profile_avatar_url', ''),
            'site_name' => $setting("site_name_{$localeKey}", config('app.name')),
            'description' => $setting("site_description_{$localeKey}", ''),
        ];

        return view('pages.home', compact(
            'locale',
            'hero',
            'aboutSection',
            'featuredPosts',
            'featuredPortfolios'
        ));
    }

    public function feed(Request $request, string $locale)
    {
        $page = $request->input('page', 1);
        $excludeIds = $request->input('exclude', []);

        $randomFeed = Content::with(['translations', 'categories.translations', 'tags.translations', 'media.variants', 'author'])
            ->whereIn('type', ['post', 'portfolio'])
            ->published()
            ->public()
            ->when(!empty($excludeIds), function ($q) use ($excludeIds) {
                $q->whereNotIn('id', $excludeIds);
            })
            ->inRandomOrder()
            ->take(12)
            ->get();

        $html = '';
        foreach ($randomFeed as $item) {
            $html .= view('components.waterfall-card-item', [
                'post' => $item,
                'locale' => $locale,
                'type' => $item->type === 'portfolio' ? 'portfolio' : 'blog'
            ])->render();
        }

        $totalCount = Content::whereIn('type', ['post', 'portfolio'])
            ->published()
            ->public()
            ->count();

        return response()->json([
            'html' => $html,
            'hasMore' => $totalCount > ($page * 12 + 24),
            'ids' => $randomFeed->pluck('id')->toArray(),
        ]);
    }

    public function setTheme(Request $request)
    {
        $theme = $request->input('theme', 'system');
        
        if (!in_array($theme, ['light', 'dark', 'system'])) {
            $theme = 'system';
        }

        Cookie::queue('theme', $theme, 60 * 24 * 365);

        return response()->json(['success' => true, 'theme' => $theme]);
    }

    private function normalizeGallery(mixed $value): array
    {
        $items = is_array($value) ? $value : (is_string($value) && $value !== '' ? [$value] : []);

        return collect($items)
            ->filter(fn ($item) => is_string($item) && $item !== '')
            ->map(function (string $item): string {
                if (str_starts_with($item, 'http://') || str_starts_with($item, 'https://') || str_starts_with($item, '/')) {
                    return $item;
                }

                return Storage::disk('public')->url($item);
            })
            ->values()
            ->all();
    }
}
