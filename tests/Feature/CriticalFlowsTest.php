<?php

namespace Tests\Feature;

use App\Models\Comment;
use App\Models\Content;
use App\Models\MediaAsset;
use App\Models\ModerationRule;
use App\Models\SecurityEvent;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class CriticalFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.url' => 'http://localhost',
            'app.default_locale' => 'zh-hans',
            'app.supported_locales' => [
                'zh-hans' => ['native' => '简体中文'],
                'zh-hant' => ['native' => '繁體中文'],
                'en' => ['native' => 'English'],
            ],
        ]);

        RateLimiter::clear('127.0.0.1');
    }

    public function test_post_page_falls_back_to_default_locale_when_selected_locale_is_missing(): void
    {
        $content = $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'ni-hao-shi-jie',
                'title' => '你好世界',
                'excerpt' => '默认语言摘要',
                'body' => '<p>默认语言内容</p>',
            ],
        ]);

        $response = $this->get('/en/blog/' . $content->translations->first()->slug);

        $response->assertOk();
        $response->assertSee('你好世界', false);
        $response->assertSee('This content is not available in your selected language.', false);
    }

    public function test_visibility_rules_redirect_guests_and_restrict_private_posts(): void
    {
        $loginOnly = $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'members-only-post',
                'title' => 'Members Only Post',
            ],
        ], [
            'visibility' => 'login',
        ]);

        $private = $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'private-editor-post',
                'title' => 'Private Editor Post',
            ],
        ], [
            'visibility' => 'private',
        ]);

        $this->get('/zh-hans/blog/' . $loginOnly->translations->first()->slug)
            ->assertRedirect('/zh-hans/login');

        $user = $this->createUser();

        $this->actingAs($user)
            ->get('/zh-hans/blog/' . $private->translations->first()->slug)
            ->assertForbidden();

        $editor = $this->createUser([
            'email' => 'editor@example.com',
            'role' => 'editor',
        ]);

        $this->actingAs($editor)
            ->get('/zh-hans/blog/' . $private->translations->first()->slug)
            ->assertOk()
            ->assertSee('Private Editor Post', false);
    }

    public function test_auto_moderation_can_approve_comment_and_increment_counter(): void
    {
        Setting::set('comment_moderation', 'auto');

        ModerationRule::create([
            'name' => 'Approve all comments',
            'rule_type' => ModerationRule::TYPE_COMMENT,
            'conditions' => [],
            'action' => ModerationRule::ACTION_APPROVE,
            'priority' => 100,
            'active' => true,
        ]);

        $content = $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'auto-approved-post',
                'title' => 'Auto Approved Post',
            ],
        ]);

        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->from('/zh-hans/blog/auto-approved-post')
            ->post('/zh-hans/comments', [
                'content_id' => $content->id,
                'body' => 'This should be approved immediately.',
            ]);

        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $this->assertDatabaseHas('comments', [
            'content_id' => $content->id,
            'user_id' => $user->id,
            'status' => 'approved',
        ]);

        $this->assertSame(1, $content->fresh()->comments_count);
    }

    public function test_invalid_media_signature_is_rejected_and_logged(): void
    {
        $asset = MediaAsset::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'image',
            'original_name' => 'cover.webp',
            'mime_type' => 'image/webp',
            'size' => 128,
            'storage_key_original' => 'originals/cover.webp',
            'disk' => 'originals',
            'status' => 'succeeded',
        ]);

        $asset->variants()->create([
            'variant_type' => 'preview',
            'storage_key' => 'previews/cover.webp',
            'disk' => 'media',
            'mime_type' => 'image/webp',
            'size' => 128,
            'watermarked' => true,
        ]);

        $this->get('/media/' . $asset->uuid . '/preview?signature=invalid')
            ->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'event_type' => SecurityEvent::TYPE_SIGNATURE_FAILED,
            'severity' => SecurityEvent::SEVERITY_WARNING,
        ]);
    }

    public function test_suspicious_bot_is_blocked_from_media_endpoint(): void
    {
        Storage::disk('media')->put('previews/bot-test.webp', 'preview-bytes');

        $asset = MediaAsset::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'image',
            'original_name' => 'bot-test.webp',
            'mime_type' => 'image/webp',
            'size' => 13,
            'storage_key_original' => 'originals/bot-test.webp',
            'disk' => 'originals',
            'status' => 'succeeded',
        ]);

        $asset->variants()->create([
            'variant_type' => 'preview',
            'storage_key' => 'previews/bot-test.webp',
            'disk' => 'media',
            'mime_type' => 'image/webp',
            'size' => 13,
            'watermarked' => true,
        ]);

        $signedUrl = $asset->getSignedUrl('preview', 5);

        $this->withHeader('User-Agent', 'Googlebot/2.1')
            ->get($signedUrl)
            ->assertForbidden();

        $this->assertDatabaseHas('security_events', [
            'event_type' => SecurityEvent::TYPE_SUSPICIOUS_CRAWL,
            'severity' => SecurityEvent::SEVERITY_WARNING,
        ]);
    }

    public function test_cross_site_media_request_is_blocked(): void
    {
        Storage::disk('media')->put('previews/cross-site.webp', 'preview-bytes');

        $asset = MediaAsset::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'image',
            'original_name' => 'cross-site.webp',
            'mime_type' => 'image/webp',
            'size' => 13,
            'storage_key_original' => 'originals/cross-site.webp',
            'disk' => 'originals',
            'status' => 'succeeded',
        ]);

        $asset->variants()->create([
            'variant_type' => 'preview',
            'storage_key' => 'previews/cross-site.webp',
            'disk' => 'media',
            'mime_type' => 'image/webp',
            'size' => 13,
            'watermarked' => true,
        ]);

        $signedUrl = $asset->getSignedUrl('preview', 5);

        $this->withHeader('User-Agent', 'Mozilla/5.0')
            ->withHeader('Sec-Fetch-Site', 'cross-site')
            ->get($signedUrl)
            ->assertForbidden();
    }

    public function test_media_responses_use_preview_only_security_headers(): void
    {
        Storage::disk('media')->put('previews/secure-preview.webp', 'preview-bytes');

        $asset = MediaAsset::create([
            'uuid' => (string) Str::uuid(),
            'type' => 'image',
            'original_name' => 'secure-preview.webp',
            'mime_type' => 'image/webp',
            'size' => 13,
            'storage_key_original' => 'originals/secure-preview.webp',
            'disk' => 'originals',
            'status' => 'succeeded',
        ]);

        $asset->variants()->create([
            'variant_type' => 'preview',
            'storage_key' => 'previews/secure-preview.webp',
            'disk' => 'media',
            'mime_type' => 'image/webp',
            'size' => 13,
            'watermarked' => true,
        ]);

        $signedUrl = $asset->getSignedUrl('preview', 5);

        $this->withHeader('User-Agent', 'Mozilla/5.0')
            ->get($signedUrl)
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noimageindex, noarchive, nosnippet')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Accept-Ranges', 'none')
            ->assertHeader('Cross-Origin-Resource-Policy', 'same-origin');
    }

    public function test_robots_txt_disallows_sensitive_paths(): void
    {
        $response = $this->get('/robots.txt');

        $response->assertOk();
        $response->assertSee('Disallow: /media/', false);
        $response->assertSee('Disallow: /api/', false);
        $response->assertSee('Disallow: /en/search', false);
    }

    public function test_search_returns_locale_matches_and_default_locale_fallbacks(): void
    {
        $this->createContent([
            [
                'locale' => 'en',
                'slug' => 'laravel-testing-guide',
                'title' => 'Laravel Testing Guide',
                'excerpt' => 'Testing in English',
                'body' => '<p>Feature tests and search coverage.</p>',
            ],
        ]);

        $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'search-fallback-guide',
                'title' => 'Search Fallback Guide',
                'excerpt' => 'Fallback result',
                'body' => '<p>Default locale fallback content.</p>',
            ],
        ]);

        $response = $this->get('/en/search?q=Guide');

        $response->assertOk();
        $response->assertSee('Laravel Testing Guide', false);
        $response->assertSee('Search Fallback Guide', false);
    }

    public function test_search_route_is_rate_limited(): void
    {
        foreach (range(1, 30) as $attempt) {
            $this->get('/en/search?q=limit-test')->assertOk();
        }

        $this->get('/en/search?q=limit-test')->assertStatus(429);
    }

    public function test_public_api_returns_expected_contract_with_locale_fallback(): void
    {
        $content = $this->createContent([
            [
                'locale' => 'zh-hans',
                'slug' => 'api-fallback-post',
                'title' => 'API Fallback Post',
                'excerpt' => 'API excerpt',
                'body' => '<p>API body</p>',
            ],
        ]);

        $this->getJson('/api/contents?locale=en')
            ->assertOk()
            ->assertJsonStructure([
                'data' => [[
                    'id',
                    'type',
                    'visibility',
                    'featured',
                    'pinned',
                    'views_count',
                    'likes_count',
                    'comments_count',
                    'translation' => [
                        'locale',
                        'slug',
                        'title',
                        'excerpt',
                    ],
                    'updated_at',
                ]],
            ])
            ->assertJsonPath('data.0.id', $content->id)
            ->assertJsonPath('data.0.translation.locale', 'zh-hans')
            ->assertJsonPath('data.0.translation.title', 'API Fallback Post');

        $this->getJson('/api/contents/' . $content->id . '?locale=en')
            ->assertOk()
            ->assertJsonPath('id', $content->id)
            ->assertJsonPath('translation.locale', 'zh-hans')
            ->assertJsonPath('translation.body_format', 'html')
            ->assertJsonPath('translation.title', 'API Fallback Post');
    }

    private function createUser(array $overrides = []): User
    {
        $attributes = array_merge([
            'name' => 'Test User',
            'email' => 'user-' . Str::uuid() . '@example.com',
            'password' => 'Password123',
            'role' => 'user',
            'status' => 'active',
        ], $overrides);

        $verifiedAt = $attributes['email_verified_at'] ?? now();
        unset($attributes['email_verified_at']);

        $user = User::create($attributes);
        $user->forceFill(['email_verified_at' => $verifiedAt])->save();

        return $user;
    }

    private function createContent(array $translations, array $overrides = []): Content
    {
        $author = $this->createUser([
            'email' => 'author-' . Str::uuid() . '@example.com',
        ]);

        $content = Content::create(array_merge([
            'type' => 'post',
            'visibility' => 'public',
            'pinned' => false,
            'featured' => false,
            'author_id' => $author->id,
        ], $overrides));

        foreach ($translations as $translation) {
            $content->translations()->create(array_merge([
                'locale' => 'zh-hans',
                'slug' => Str::slug($translation['title'] ?? Str::random(8)),
                'title' => 'Untitled',
                'excerpt' => null,
                'body' => '<p>Body</p>',
                'body_format' => 'html',
                'status' => 'published',
                'published_at' => now()->subMinute(),
            ], $translation));
        }

        return $content->load('translations');
    }
}
