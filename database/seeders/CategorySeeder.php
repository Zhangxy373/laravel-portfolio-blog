<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\CategoryI18n;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'sort_order' => 1,
                'translations' => [
                    'zh-hans' => ['name' => '技术', 'slug' => 'tech', 'description' => '技术相关文章'],
                    'zh-hant' => ['name' => '技術', 'slug' => 'tech', 'description' => '技術相關文章'],
                    'en' => ['name' => 'Technology', 'slug' => 'tech', 'description' => 'Technology related articles'],
                ],
            ],
            [
                'sort_order' => 2,
                'translations' => [
                    'zh-hans' => ['name' => '设计', 'slug' => 'design', 'description' => '设计相关文章'],
                    'zh-hant' => ['name' => '設計', 'slug' => 'design', 'description' => '設計相關文章'],
                    'en' => ['name' => 'Design', 'slug' => 'design', 'description' => 'Design related articles'],
                ],
            ],
            [
                'sort_order' => 3,
                'translations' => [
                    'zh-hans' => ['name' => '生活', 'slug' => 'life', 'description' => '生活随笔'],
                    'zh-hant' => ['name' => '生活', 'slug' => 'life', 'description' => '生活隨筆'],
                    'en' => ['name' => 'Life', 'slug' => 'life', 'description' => 'Life essays'],
                ],
            ],
            [
                'sort_order' => 4,
                'translations' => [
                    'zh-hans' => ['name' => 'PPT设计', 'slug' => 'ppt', 'description' => 'PPT设计作品'],
                    'zh-hant' => ['name' => 'PPT設計', 'slug' => 'ppt', 'description' => 'PPT設計作品'],
                    'en' => ['name' => 'PPT Design', 'slug' => 'ppt', 'description' => 'PPT design works'],
                ],
            ],
            [
                'sort_order' => 5,
                'translations' => [
                    'zh-hans' => ['name' => '科研绘图', 'slug' => 'scientific-illustration', 'description' => '科研绘图作品'],
                    'zh-hant' => ['name' => '科研繪圖', 'slug' => 'scientific-illustration', 'description' => '科研繪圖作品'],
                    'en' => ['name' => 'Scientific Illustration', 'slug' => 'scientific-illustration', 'description' => 'Scientific illustration works'],
                ],
            ],
            [
                'sort_order' => 6,
                'translations' => [
                    'zh-hans' => ['name' => '视频剪辑', 'slug' => 'video', 'description' => '视频剪辑作品'],
                    'zh-hant' => ['name' => '視頻剪輯', 'slug' => 'video', 'description' => '視頻剪輯作品'],
                    'en' => ['name' => 'Video Editing', 'slug' => 'video', 'description' => 'Video editing works'],
                ],
            ],
            [
                'sort_order' => 7,
                'translations' => [
                    'zh-hans' => ['name' => '开源项目', 'slug' => 'open-source', 'description' => '开源项目'],
                    'zh-hant' => ['name' => '開源項目', 'slug' => 'open-source', 'description' => '開源項目'],
                    'en' => ['name' => 'Open Source', 'slug' => 'open-source', 'description' => 'Open source projects'],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $category = Category::create([
                'sort_order' => $categoryData['sort_order'],
            ]);

            foreach ($categoryData['translations'] as $locale => $translation) {
                CategoryI18n::create([
                    'category_id' => $category->id,
                    'locale' => $locale,
                    'name' => $translation['name'],
                    'slug' => $translation['slug'],
                    'description' => $translation['description'],
                ]);
            }
        }
    }
}
