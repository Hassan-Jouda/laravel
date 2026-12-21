<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageAndGuideTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanad.demo' => true]);
        $this->seed();
    }

    public function test_language_switch_preserves_page_and_form_values(): void
    {
        $this->get('/apply')->assertOk()->assertHeader('Content-Language', 'ar')
            ->assertSee('lang="ar" dir="rtl"', false)->assertSee('English')->assertSee('اسأل سند');
        $this->post('/language/en')->assertStatus(303)->assertRedirect('/apply')
            ->assertCookie('sanad_language', 'en');
        $this->withCookie('sanad_language', 'en')->get('/apply')->assertOk()
            ->assertHeader('Content-Language', 'en')->assertSee('lang="en" dir="ltr"', false)
            ->assertSee('value="مندوب مفوض"', false)->assertSee('Authorized representative')
            ->assertSee('العربية')->assertSee('Ask Sanad');
        $this->post('/language/ar')->assertCookie('sanad_language', 'ar');
        $this->post('/language/fr')->assertNotFound();
    }

    public function test_background_requests_do_not_replace_the_language_return_page(): void
    {
        $admin = User::where('email', 'admin@sanad.test')->sole();
        $this->actingAs($admin)->get('/profile')->assertOk();
        $this->getJson('/messages/unread')->assertOk();
        $this->get('/avatars/'.$admin->id)->assertNotFound();
        $this->post('/language/en')->assertRedirect('/profile');
    }

    public function test_guide_and_faq_have_the_same_answers_in_each_language(): void
    {
        $topics = json_decode(file_get_contents(public_path('sanad-guide.json')), true, 512, JSON_THROW_ON_ERROR);
        $this->assertGreaterThanOrEqual(24, count($topics));
        foreach (['en', 'ar'] as $locale) {
            $response = $this->withCookie('sanad_language', $locale)->get('/faq')->assertOk();
            foreach ($topics as $topic) {
                $response->assertSee($topic[$locale][0])->assertSee($topic[$locale][1]);
            }
        }
    }

    public function test_english_workspace_and_response_headers(): void
    {
        $admin = User::where('email', 'admin@sanad.test')->sole();
        $this->actingAs($admin)->withCookie('sanad_language', 'en');
        foreach (['dashboard','applications','camps','reports','distribution','users','profile','messages','urgent','complaints','campaigns','audit'] as $page) {
            $response = $this->get(route($page))->assertOk()->assertSee('Dashboard')
                ->assertSee('lang="en" dir="ltr"', false)->assertSee('Ask Sanad')
                ->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertStringContainsString("script-src 'self'", $response->headers->get('Content-Security-Policy'));
        }
    }

    public function test_user_rename_accepts_only_the_name_field(): void
    {
        $admin = User::where('email', 'admin@sanad.test')->sole();
        $staff = User::where('email', 'registration@sanad.test')->sole();
        $url = route('users.rename', $staff);
        $this->actingAs($admin)->patch($url, ['full_name' => 'Updated name', 'note' => 'Extra field'])
            ->assertStatus(422);
        $this->assertSame($staff->full_name, $staff->fresh()->full_name);
        $this->patch($url, ['full_name' => 'Updated name'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Updated name', $staff->fresh()->full_name);
    }
}
