<?php

namespace App\Http\Controllers;

use App\Models\Content;
use App\Models\ProfileSection;
use App\Models\Setting;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfileController extends Controller
{
    public function index(string $locale)
    {
        $sections = ProfileSection::with(['translations', 'items.translations'])
            ->visible()
            ->ordered()
            ->get();

        $featuredPosts = Content::with('translations')
            ->ofType('post')
            ->published()
            ->public()
            ->featured()
            ->latest()
            ->take(3)
            ->get();

        $featuredPortfolios = Content::with(['translations', 'media.variants'])
            ->ofType('portfolio')
            ->published()
            ->public()
            ->featured()
            ->latest()
            ->take(4)
            ->get();

        $contacts = [
            'email' => Setting::get('contact_email', ''),
            'github' => Setting::get('social_github', ''),
            'google_scholar' => Setting::get('social_google_scholar', ''),
            'xiaohongshu' => Setting::get('social_xiaohongshu', ''),
            'bilibili' => Setting::get('social_bilibili', ''),
            'wechat' => Setting::get('social_wechat', ''),
            'youtube' => Setting::get('social_youtube', ''),
            'zhihu' => Setting::get('social_zhihu', ''),
        ];

        $profileBasics = [
            'name' => Setting::get("profile_name_{$this->localeKey($locale)}", Setting::get('profile_name_en', config('app.name'))),
            'headline' => Setting::get("profile_headline_{$this->localeKey($locale)}", ''),
            'avatar' => Setting::get('profile_avatar_url', ''),
            'education' => Setting::get("profile_education_{$this->localeKey($locale)}", ''),
            'statement' => Setting::get("profile_statement_{$this->localeKey($locale)}", ''),
        ];

        return view('pages.profile.index', compact(
            'locale',
            'sections',
            'featuredPosts',
            'featuredPortfolios',
            'contacts',
            'profileBasics'
        ));
    }

    public function exportResume(string $locale): StreamedResponse
    {
        $sections = ProfileSection::with(['translations', 'items.translations'])
            ->visible()
            ->ordered()
            ->get();

        $localeKey = $this->localeKey($locale);
        $name = Setting::get("profile_name_{$localeKey}", Setting::get('profile_name_en', 'Resume'));
        $headline = Setting::get("profile_headline_{$localeKey}", '');
        $statement = Setting::get("profile_statement_{$localeKey}", '');
        $education = Setting::get("profile_education_{$localeKey}", '');

        $lines = [
            '# ' . ($name ?: 'Resume'),
            '',
        ];

        if ($headline) {
            $lines[] = $headline;
            $lines[] = '';
        }

        if ($education) {
            $lines[] = '## ' . __('Education');
            $lines[] = $education;
            $lines[] = '';
        }

        if ($statement) {
            $lines[] = '## ' . __('Personal Statement');
            $lines[] = $statement;
            $lines[] = '';
        }

        foreach ($sections as $section) {
            $sectionTrans = $section->getTranslationOrFallback($locale);
            if (!$sectionTrans) {
                continue;
            }

            $lines[] = '## ' . ($sectionTrans->title ?: ucfirst($section->section_type));
            if (!empty($sectionTrans->subtitle)) {
                $lines[] = $sectionTrans->subtitle;
            }
            if (!empty($sectionTrans->content)) {
                $lines[] = $sectionTrans->content;
            }

            foreach ($section->items->where('visible', true) as $item) {
                $itemTrans = $item->getTranslationOrFallback($locale);
                if (!$itemTrans) {
                    continue;
                }

                $title = $itemTrans->title;
                $org = $itemTrans->organization ? ' - ' . $itemTrans->organization : '';
                $date = $item->getDateRange();
                $lines[] = '- **' . $title . $org . '**' . ($date ? ' (' . $date . ')' : '');
                if (!empty($itemTrans->description)) {
                    $lines[] = '  - ' . preg_replace('/\s+/', ' ', strip_tags((string) $itemTrans->description));
                }
            }
            $lines[] = '';
        }

        $filename = 'resume-' . $locale . '-' . now()->format('Ymd-His') . '.md';
        $content = implode("\n", $lines);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, $filename, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
        ]);
    }

    private function localeKey(string $locale): string
    {
        return str_replace('-', '_', strtolower($locale));
    }
}
