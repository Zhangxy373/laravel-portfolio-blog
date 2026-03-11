<?php

namespace Database\Seeders;

use App\Models\Tag;
use App\Models\TagI18n;
use Illuminate\Database\Seeder;

class TagSeeder extends Seeder
{
    public function run(): void
    {
        $tags = [
            [
                'zh-hans' => ['name' => 'Laravel', 'slug' => 'laravel'],
                'zh-hant' => ['name' => 'Laravel', 'slug' => 'laravel'],
                'en' => ['name' => 'Laravel', 'slug' => 'laravel'],
            ],
            [
                'zh-hans' => ['name' => 'PHP', 'slug' => 'php'],
                'zh-hant' => ['name' => 'PHP', 'slug' => 'php'],
                'en' => ['name' => 'PHP', 'slug' => 'php'],
            ],
            [
                'zh-hans' => ['name' => 'JavaScript', 'slug' => 'javascript'],
                'zh-hant' => ['name' => 'JavaScript', 'slug' => 'javascript'],
                'en' => ['name' => 'JavaScript', 'slug' => 'javascript'],
            ],
            [
                'zh-hans' => ['name' => '教程', 'slug' => 'tutorial'],
                'zh-hant' => ['name' => '教程', 'slug' => 'tutorial'],
                'en' => ['name' => 'Tutorial', 'slug' => 'tutorial'],
            ],
            [
                'zh-hans' => ['name' => '开源', 'slug' => 'opensource'],
                'zh-hant' => ['name' => '開源', 'slug' => 'opensource'],
                'en' => ['name' => 'Open Source', 'slug' => 'opensource'],
            ],
            [
                'zh-hans' => ['name' => '设计', 'slug' => 'design'],
                'zh-hant' => ['name' => '設計', 'slug' => 'design'],
                'en' => ['name' => 'Design', 'slug' => 'design'],
            ],
        ];

        foreach ($tags as $tagTranslations) {
            $tag = Tag::create([]);

            foreach ($tagTranslations as $locale => $translation) {
                TagI18n::create([
                    'tag_id' => $tag->id,
                    'locale' => $locale,
                    'name' => $translation['name'],
                    'slug' => $translation['slug'],
                ]);
            }
        }
    }
}
