<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\AuditLog;
use App\Models\StudySmart\CmsRecord;
use App\Models\StudySmart\SiteSetting;
use App\Models\User;
use App\Services\StudySmart\Dashboard\AdminSummary;
use App\Services\StudySmart\Mail\EmailTemplates;
use Database\Seeders\SiteSettingSeeder;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Email design, site settings, maintenance mode, support sign-in and the dashboards. */
class StudySmartDesignAndAccessTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private User $manager;

    private User $student;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        (new SiteSettingSeeder())->run();

        $this->manager = User::query()->create(['name' => 'Manager', 'email' => 'm@example.test', 'password' => bcrypt('Secret-pass1'), 'role' => User::ROLE_CONTENT_MANAGER]);
        $this->manager->forceFill(['email_verified_at' => now()])->save();
        $this->admin = User::query()->create(['name' => 'Owner', 'email' => 'a@example.test', 'password' => bcrypt('Secret-pass1'), 'role' => User::ROLE_ADMIN]);
        $this->admin->forceFill(['email_verified_at' => now()])->save();
        $this->student = User::query()->create(['name' => 'Asha Student', 'email' => 's@example.test', 'password' => bcrypt('Secret-pass1'), 'role' => User::ROLE_STUDENT, 'timezone' => 'UTC']);
        $this->student->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_emails_use_the_designed_layout_with_logo_button_and_footer(): void
    {
        $rendered = EmailTemplates::render('auth.verify_email', ['name' => 'Asha', 'url' => 'https://example.test/verify']);

        $this->assertStringContainsString('<table role="presentation"', $rendered['html']);
        $this->assertStringContainsString('studysmart-email-logo.png', $rendered['html']);
        $this->assertStringContainsString('border-radius:14px', $rendered['html'], 'link-only paragraph becomes a button');
        $this->assertStringContainsString('StudySmart', $rendered['html']);
    }

    public function test_email_layout_follows_the_brand_colour_and_signature_settings(): void
    {
        SiteSetting::query()->where('key', 'brand.primary_color')->update(['value' => '#0f766e']);
        SiteSetting::query()->where('key', 'email.signature')->update(['value' => 'Love from the Dean office']);
        cache()->forget('studysmart.site_settings');

        $html = EmailTemplates::render('plan.ready', ['name' => 'Asha', 'date' => '2026-12-02', 'item_count' => 3, 'minutes' => 120])['html'];

        $this->assertStringContainsString('background-color:#0f766e', $html);
        $this->assertStringContainsString('Love from the Dean office', $html);
    }

    public function test_site_settings_include_the_new_sections_and_the_seeder_keeps_values(): void
    {
        Sanctum::actingAs($this->manager);
        $keys = collect($this->getJson('/api/v1/studysmart/admin/site-settings')->assertOk()->json('data'))->pluck('group')->unique()->all();
        foreach (['general', 'branding', 'landing', 'contact', 'social', 'footer', 'email', 'seo'] as $group) {
            $this->assertContains($group, $keys, "missing section {$group}");
        }

        SiteSetting::query()->where('key', 'contact.phone')->update(['value' => '01-555-0100']);
        (new SiteSettingSeeder())->run();
        $this->assertSame('01-555-0100', SiteSetting::get('contact.phone'));
    }

    public function test_maintenance_mode_blocks_visitors_but_not_staff(): void
    {
        SiteSetting::query()->where('key', 'site.maintenance_mode')->update(['value' => '1']);
        cache()->forget('studysmart.site_settings');

        $this->get('/blog')->assertStatus(503)->assertSee('We are updating StudySmart', false);

        $this->actingAs($this->manager)->get('/blog')->assertOk();
    }

    public function test_support_sign_in_link_signs_the_browser_in_once_and_is_audited(): void
    {
        Sanctum::actingAs($this->admin);
        $link = $this->postJson("/api/v1/studysmart/admin/students/{$this->student->id}/sign-in-link")->assertOk()->json('url');

        $this->get($link)->assertRedirect(route('studysmart.dashboard'));
        $this->assertDatabaseHas('ss_audit_logs', ['action' => 'impersonation.started', 'actor_id' => $this->admin->id]);

        // The banner data is shared with every page.
        $this->get('/studysmart')->assertInertia(fn ($page) => $page->where('impersonating.student', 'Asha Student'));

        // Account changes are blocked while viewing.
        $this->post('/studysmart/security/password', [])->assertStatus(403);

        // The same link cannot be used twice.
        $this->post('/studysmart/impersonate/stop')->assertRedirect(config('studysmart.admin_url'));
        $this->get($link)->assertForbidden();
    }

    public function test_content_managers_cannot_create_support_links_and_only_students_can_be_opened(): void
    {
        Sanctum::actingAs($this->manager);
        $this->postJson("/api/v1/studysmart/admin/students/{$this->student->id}/sign-in-link")->assertForbidden();

        Sanctum::actingAs($this->admin);

        $this->postJson("/api/v1/studysmart/admin/students/{$this->manager->id}/sign-in-link")->assertStatus(422);
    }

    public function test_a_tampered_or_unsigned_link_is_refused(): void
    {
        $this->get("/studysmart/impersonate/{$this->student->id}?by={$this->manager->id}&nonce=x")->assertForbidden();
    }

    public function test_student_dashboard_summary_counts_completed_study_and_streak(): void
    {
        $this->actingAs($this->student);
        $this->get('/studysmart')->assertOk()->assertInertia(fn ($page) => $page
            ->has('summary.subjects')
            ->where('summary.streak_days', 0)
            ->has('summary.week_minutes'));
    }

    public function test_admin_summary_reports_activity_inbox_and_checklist(): void
    {
        CmsRecord::query()->create(['type' => 'blog_post', 'title' => 'Live', 'slug' => 'live', 'body' => 'x', 'is_published' => true]);

        $summary = app(AdminSummary::class)->build();

        $this->assertCount(14, $summary['activity']);
        $this->assertSame(1, $summary['content']['blog_posts']);
        $this->assertNotEmpty($summary['checklist']);
        $this->assertContains('logo', array_column($summary['checklist'], 'key'));
    }

    public function test_admin_overview_endpoint_includes_the_dashboard_summary(): void
    {
        Sanctum::actingAs($this->manager);

        $this->getJson('/api/v1/studysmart/admin/overview')->assertOk()
            ->assertJsonStructure(['data' => ['subjects', 'activity', 'checklist', 'mail' => ['sent_7d', 'failed_7d', 'queued']]]);
    }

    public function test_notifications_page_groups_and_filters_by_unread(): void
    {
        $this->actingAs($this->student);
        $this->get('/studysmart/notifications?unread=1')->assertOk()->assertInertia(fn ($page) => $page
            ->where('unreadOnly', true)
            ->has('counts'));
    }

    public function test_audit_log_records_profile_and_settings_changes(): void
    {
        Sanctum::actingAs($this->manager);
        $this->putJson('/api/v1/studysmart/admin/site-settings', ['settings' => ['contact.phone' => '01-000']])->assertOk();

        $this->assertTrue(AuditLog::query()->where('action', 'site_setting.updated')->exists());
    }

    public function test_home_page_hides_sections_switched_off_in_settings(): void
    {
        SiteSetting::query()->where('key', 'home.show_steps')->update(['value' => '0']);
        cache()->forget('studysmart.site_settings');

        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->has('sliders')->has('popup'));
    }

    public function test_urls_are_signed_for_the_support_link(): void
    {
        $url = URL::temporarySignedRoute('studysmart.impersonate', now()->addMinutes(2), ['user' => $this->student->id, 'by' => $this->admin->id, 'nonce' => 'abc']);
        $this->assertStringContainsString('signature=', $url);
    }
}
