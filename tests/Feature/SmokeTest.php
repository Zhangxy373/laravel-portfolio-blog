<?php

namespace Tests\Feature;

use Tests\TestCase;

class SmokeTest extends TestCase
{
    public function test_root_redirects_to_default_locale(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/zh-hans');
    }

    public function test_theme_endpoint_accepts_valid_value(): void
    {
        $response = $this->postJson('/theme', ['theme' => 'dark']);

        $response->assertOk()->assertJson([
            'success' => true,
            'theme' => 'dark',
        ]);
    }

    public function test_named_routes_are_registered(): void
    {
        $this->assertTrue(app('router')->has('home'));
        $this->assertTrue(app('router')->has('profile'));
        $this->assertTrue(app('router')->has('blog.index'));
        $this->assertTrue(app('router')->has('portfolio.index'));
        $this->assertTrue(app('router')->has('profile.resume.export'));
    }

    public function test_admin_login_page_uses_english_copy(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('Sign in', false);
    }
}
