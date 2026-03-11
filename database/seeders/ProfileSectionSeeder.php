<?php

namespace Database\Seeders;

use App\Models\ProfileSection;
use App\Models\ProfileSectionI18n;
use App\Models\ProfileItem;
use App\Models\ProfileItemI18n;
use Illuminate\Database\Seeder;

class ProfileSectionSeeder extends Seeder
{
    public function run(): void
    {
        $aboutSection = ProfileSection::create([
            'section_type' => 'about',
            'sort_order' => 1,
            'visible' => true,
        ]);

        ProfileSectionI18n::create([
            'profile_section_id' => $aboutSection->id,
            'locale' => 'zh-hans',
            'title' => '关于我',
            'content' => '我是一名热爱技术和创意的开发者，专注于 Web 开发和用户体验设计。',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $aboutSection->id,
            'locale' => 'zh-hant',
            'title' => '關於我',
            'content' => '我是一名熱愛技術和創意的開發者，專注於 Web 開發和用戶體驗設計。',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $aboutSection->id,
            'locale' => 'en',
            'title' => 'About Me',
            'content' => 'I am a developer passionate about technology and creativity, focusing on Web development and user experience design.',
        ]);

        $educationSection = ProfileSection::create([
            'section_type' => 'education',
            'sort_order' => 2,
            'visible' => true,
        ]);

        ProfileSectionI18n::create([
            'profile_section_id' => $educationSection->id,
            'locale' => 'zh-hans',
            'title' => '教育经历',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $educationSection->id,
            'locale' => 'zh-hant',
            'title' => '教育經歷',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $educationSection->id,
            'locale' => 'en',
            'title' => 'Education',
        ]);

        $eduItem = ProfileItem::create([
            'profile_section_id' => $educationSection->id,
            'item_type' => 'education',
            'start_date' => '2018-09-01',
            'end_date' => '2022-06-30',
            'is_current' => false,
            'sort_order' => 1,
            'visible' => true,
        ]);

        ProfileItemI18n::create([
            'profile_item_id' => $eduItem->id,
            'locale' => 'zh-hans',
            'title' => '计算机科学与技术 学士',
            'organization' => '示例大学',
            'location' => '北京',
            'description' => '主修计算机科学，GPA: 3.8/4.0',
        ]);
        ProfileItemI18n::create([
            'profile_item_id' => $eduItem->id,
            'locale' => 'zh-hant',
            'title' => '計算機科學與技術 學士',
            'organization' => '示例大學',
            'location' => '北京',
            'description' => '主修計算機科學，GPA: 3.8/4.0',
        ]);
        ProfileItemI18n::create([
            'profile_item_id' => $eduItem->id,
            'locale' => 'en',
            'title' => 'Bachelor of Computer Science',
            'organization' => 'Example University',
            'location' => 'Beijing',
            'description' => 'Major in Computer Science, GPA: 3.8/4.0',
        ]);

        $experienceSection = ProfileSection::create([
            'section_type' => 'experience',
            'sort_order' => 3,
            'visible' => true,
        ]);

        ProfileSectionI18n::create([
            'profile_section_id' => $experienceSection->id,
            'locale' => 'zh-hans',
            'title' => '工作经历',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $experienceSection->id,
            'locale' => 'zh-hant',
            'title' => '工作經歷',
        ]);
        ProfileSectionI18n::create([
            'profile_section_id' => $experienceSection->id,
            'locale' => 'en',
            'title' => 'Experience',
        ]);

        $expItem = ProfileItem::create([
            'profile_section_id' => $experienceSection->id,
            'item_type' => 'experience',
            'start_date' => '2022-07-01',
            'is_current' => true,
            'sort_order' => 1,
            'visible' => true,
        ]);

        ProfileItemI18n::create([
            'profile_item_id' => $expItem->id,
            'locale' => 'zh-hans',
            'title' => '全栈开发工程师',
            'organization' => '示例科技公司',
            'location' => '上海',
            'description' => '负责公司核心产品的开发和维护',
            'highlights' => ['开发了用户管理系统', '优化了数据库性能', '带领团队完成多个项目'],
        ]);
        ProfileItemI18n::create([
            'profile_item_id' => $expItem->id,
            'locale' => 'zh-hant',
            'title' => '全棧開發工程師',
            'organization' => '示例科技公司',
            'location' => '上海',
            'description' => '負責公司核心產品的開發和維護',
            'highlights' => ['開發了用戶管理系統', '優化了數據庫性能', '帶領團隊完成多個項目'],
        ]);
        ProfileItemI18n::create([
            'profile_item_id' => $expItem->id,
            'locale' => 'en',
            'title' => 'Full Stack Developer',
            'organization' => 'Example Tech Company',
            'location' => 'Shanghai',
            'description' => 'Responsible for development and maintenance of core products',
            'highlights' => ['Developed user management system', 'Optimized database performance', 'Led team to complete multiple projects'],
        ]);
    }
}
