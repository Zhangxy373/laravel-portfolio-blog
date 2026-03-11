<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        Setting::set('site_name_zh_hans', '个人作品集', 'site', true);
        Setting::set('site_name_zh_hant', '個人作品集', 'site', true);
        Setting::set('site_name_en', 'Portfolio', 'site', true);

        Setting::set('site_description_zh_hans', '展示我的作品、思考和创作历程', 'site', true);
        Setting::set('site_description_zh_hant', '展示我的作品、思考和創作歷程', 'site', true);
        Setting::set('site_description_en', 'Showcasing my work, thoughts, and creative journey', 'site', true);

        Setting::set('contact_email', 'hello@portfolio.local', 'contact', true);
        Setting::set('social_github', 'https://github.com', 'social', true);

        Setting::set('comment_moderation', 'manual', 'moderation', false);
        Setting::set('comment_rate_limit', 10, 'moderation', false);

        Setting::set('media_signed_url_expiry', 30, 'media', false);
        Setting::set('watermark_text', 'Portfolio', 'media', false);
        Setting::set('watermark_opacity', 0.3, 'media', false);
    }
}
