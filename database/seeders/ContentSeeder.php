<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Content;
use App\Models\ContentI18n;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('role', 'admin')->first();

        $post1 = Content::create([
            'type' => 'post',
            'visibility' => 'public',
            'pinned' => true,
            'featured' => true,
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $post1->id,
            'locale' => 'zh-hans',
            'slug' => 'welcome-to-my-blog',
            'title' => '欢迎来到我的博客',
            'excerpt' => '这是我的第一篇博客文章，介绍这个网站的功能和我的创作计划。',
            'body' => '<p>欢迎来到我的个人博客！</p><p>这个网站是使用 Laravel 和 Filament 构建的，支持三种语言：简体中文、繁体中文和英文。</p><h2>功能特点</h2><ul><li>多语言支持</li><li>主题切换（日间/夜间/跟随系统）</li><li>作品集展示</li><li>博客系统</li><li>评论功能</li></ul><p>希望你能喜欢这里的内容！</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $post1->id,
            'locale' => 'zh-hant',
            'slug' => 'welcome-to-my-blog',
            'title' => '歡迎來到我的博客',
            'excerpt' => '這是我的第一篇博客文章，介紹這個網站的功能和我的創作計劃。',
            'body' => '<p>歡迎來到我的個人博客！</p><p>這個網站是使用 Laravel 和 Filament 構建的，支持三種語言：簡體中文、繁體中文和英文。</p><h2>功能特點</h2><ul><li>多語言支持</li><li>主題切換（日間/夜間/跟隨系統）</li><li>作品集展示</li><li>博客系統</li><li>評論功能</li></ul><p>希望你能喜歡這裡的內容！</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $post1->id,
            'locale' => 'en',
            'slug' => 'welcome-to-my-blog',
            'title' => 'Welcome to My Blog',
            'excerpt' => 'This is my first blog post, introducing the features of this website and my creative plans.',
            'body' => '<p>Welcome to my personal blog!</p><p>This website is built with Laravel and Filament, supporting three languages: Simplified Chinese, Traditional Chinese, and English.</p><h2>Features</h2><ul><li>Multi-language support</li><li>Theme switching (Light/Dark/System)</li><li>Portfolio showcase</li><li>Blog system</li><li>Comment functionality</li></ul><p>Hope you enjoy the content here!</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $techCategory = Category::whereHas('translations', fn($q) => $q->where('slug', 'tech'))->first();
        if ($techCategory) {
            $post1->categories()->attach($techCategory->id);
        }

        $laravelTag = Tag::whereHas('translations', fn($q) => $q->where('slug', 'laravel'))->first();
        $phpTag = Tag::whereHas('translations', fn($q) => $q->where('slug', 'php'))->first();
        if ($laravelTag) $post1->tags()->attach($laravelTag->id);
        if ($phpTag) $post1->tags()->attach($phpTag->id);

        $post2 = Content::create([
            'type' => 'post',
            'visibility' => 'public',
            'featured' => true,
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $post2->id,
            'locale' => 'zh-hans',
            'slug' => 'laravel-development-tips',
            'title' => 'Laravel 开发技巧分享',
            'excerpt' => '分享一些在 Laravel 开发中常用的技巧和最佳实践。',
            'body' => '<p>在这篇文章中，我将分享一些 Laravel 开发的实用技巧。</p><h2>1. 使用 Eloquent 查询作用域</h2><p>查询作用域可以让你的代码更加简洁和可重用。</p><h2>2. 善用缓存</h2><p>适当使用缓存可以显著提升应用性能。</p><h2>3. 编写测试</h2><p>测试是保证代码质量的重要手段。</p>',
            'status' => 'published',
            'published_at' => now()->subDays(3),
        ]);

        ContentI18n::create([
            'content_id' => $post2->id,
            'locale' => 'en',
            'slug' => 'laravel-development-tips',
            'title' => 'Laravel Development Tips',
            'excerpt' => 'Sharing some commonly used tips and best practices in Laravel development.',
            'body' => '<p>In this article, I will share some practical tips for Laravel development.</p><h2>1. Use Eloquent Query Scopes</h2><p>Query scopes can make your code more concise and reusable.</p><h2>2. Use Caching Wisely</h2><p>Proper use of caching can significantly improve application performance.</p><h2>3. Write Tests</h2><p>Testing is an important means to ensure code quality.</p>',
            'status' => 'published',
            'published_at' => now()->subDays(3),
        ]);

        if ($techCategory) {
            $post2->categories()->attach($techCategory->id);
        }
        if ($laravelTag) $post2->tags()->attach($laravelTag->id);

        $portfolio1 = Content::create([
            'type' => 'portfolio',
            'visibility' => 'public',
            'featured' => true,
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $portfolio1->id,
            'locale' => 'zh-hans',
            'slug' => 'project-management-system',
            'title' => '项目管理系统',
            'excerpt' => '一个现代化的项目管理系统，支持团队协作和任务跟踪。',
            'body' => '<p>这是一个功能完整的项目管理系统，主要功能包括：</p><ul><li>任务管理</li><li>团队协作</li><li>进度跟踪</li><li>文件共享</li></ul><p>技术栈：Laravel + Vue.js + MySQL</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $portfolio1->id,
            'locale' => 'en',
            'slug' => 'project-management-system',
            'title' => 'Project Management System',
            'excerpt' => 'A modern project management system supporting team collaboration and task tracking.',
            'body' => '<p>This is a fully-featured project management system with main features including:</p><ul><li>Task management</li><li>Team collaboration</li><li>Progress tracking</li><li>File sharing</li></ul><p>Tech stack: Laravel + Vue.js + MySQL</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $openSourceCategory = Category::whereHas('translations', fn($q) => $q->where('slug', 'open-source'))->first();
        if ($openSourceCategory) {
            $portfolio1->categories()->attach($openSourceCategory->id);
        }

        $portfolio2 = Content::create([
            'type' => 'portfolio',
            'visibility' => 'public',
            'featured' => true,
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $portfolio2->id,
            'locale' => 'zh-hans',
            'slug' => 'scientific-poster-design',
            'title' => '科研海报设计',
            'excerpt' => '为学术会议设计的科研海报作品集。',
            'body' => '<p>这是我为各种学术会议设计的科研海报作品。</p><p>设计理念：简洁、清晰、专业。</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $portfolio2->id,
            'locale' => 'en',
            'slug' => 'scientific-poster-design',
            'title' => 'Scientific Poster Design',
            'excerpt' => 'Scientific poster portfolio designed for academic conferences.',
            'body' => '<p>These are scientific posters I designed for various academic conferences.</p><p>Design philosophy: Simple, clear, and professional.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $sciCategory = Category::whereHas('translations', fn($q) => $q->where('slug', 'scientific-illustration'))->first();
        if ($sciCategory) {
            $portfolio2->categories()->attach($sciCategory->id);
        }

        $privacyPage = Content::create([
            'type' => 'page',
            'visibility' => 'public',
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $privacyPage->id,
            'locale' => 'zh-hans',
            'slug' => 'privacy',
            'title' => '隐私政策',
            'body' => '<h1>隐私政策</h1><p>我们重视您的隐私。本隐私政策说明了我们如何收集、使用和保护您的个人信息。</p><h2>信息收集</h2><p>我们可能收集您的姓名、电子邮件地址等信息。</p><h2>信息使用</h2><p>我们使用收集的信息来提供和改进我们的服务。</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $privacyPage->id,
            'locale' => 'en',
            'slug' => 'privacy',
            'title' => 'Privacy Policy',
            'body' => '<h1>Privacy Policy</h1><p>We value your privacy. This privacy policy explains how we collect, use, and protect your personal information.</p><h2>Information Collection</h2><p>We may collect information such as your name and email address.</p><h2>Information Use</h2><p>We use the collected information to provide and improve our services.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $termsPage = Content::create([
            'type' => 'page',
            'visibility' => 'public',
            'author_id' => $admin->id,
        ]);

        ContentI18n::create([
            'content_id' => $termsPage->id,
            'locale' => 'zh-hans',
            'slug' => 'terms',
            'title' => '服务条款',
            'body' => '<h1>服务条款</h1><p>欢迎使用我们的服务。使用本网站即表示您同意以下条款。</p><h2>使用规则</h2><p>您同意不会滥用我们的服务。</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        ContentI18n::create([
            'content_id' => $termsPage->id,
            'locale' => 'en',
            'slug' => 'terms',
            'title' => 'Terms of Service',
            'body' => '<h1>Terms of Service</h1><p>Welcome to use our services. By using this website, you agree to the following terms.</p><h2>Usage Rules</h2><p>You agree not to abuse our services.</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);
    }
}
