<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\SiteSetting;
use App\Models\User;
use App\Support\StudySmart\SiteSettingDefaults;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartSiteTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $this->artisan('db:seed', ['--class' => 'Database\\Seeders\\SiteSettingSeeder']);
    }

    public function test_landing_page_renders_editable_copy_and_features(): void
    {
        $version = (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'));
        $response = $this->withHeaders(['X-Inertia' => 'true', 'X-Inertia-Version' => $version, 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html'])
            ->get('/')->assertOk()->json();

        $this->assertSame('public/Home', $response['component']);
        $this->assertSame(SiteSettingDefaults::all()['home.hero_title']['value'], $response['props']['site']['home.hero_title']);
        $this->assertCount(4, $response['props']['features']);
        $this->assertSame('Daily plan that fits your time', $response['props']['features'][0]['title']);
    }

    public function test_site_settings_are_editable_by_managers_only(): void
    {
        Sanctum::actingAs(User::query()->create(['name' => 'S', 'email' => 's@example.test', 'password' => 'x', 'role' => 'student']));
        $this->getJson('/api/v1/studysmart/admin/site-settings')->assertForbidden();

        Sanctum::actingAs(User::query()->create(['name' => 'M', 'email' => 'm@example.test', 'password' => 'x', 'role' => 'content_manager']));
        $this->putJson('/api/v1/studysmart/admin/site-settings', ['settings' => ['site.tagline' => 'Study smarter']])->assertOk();
        $this->assertSame('Study smarter', SiteSetting::get('site.tagline'));

        // Unknown keys are ignored rather than created.
        $this->putJson('/api/v1/studysmart/admin/site-settings', ['settings' => ['made.up' => 'x']])->assertOk();
        $this->assertDatabaseMissing('ss_site_settings', ['key' => 'made.up']);
    }

    public function test_email_templates_describe_their_tokens(): void
    {
        Sanctum::actingAs(User::query()->create(['name' => 'M', 'email' => 'm@example.test', 'password' => 'x', 'role' => 'content_manager']));

        $row = collect($this->getJson('/api/v1/studysmart/admin/email-templates')->json('data'))
            ->firstWhere('key', 'auth.password_reset');

        $this->assertArrayHasKey('url', $row['token_help']);
        $this->assertNotSame('', $row['token_help']['url']);
    }

    public function test_logo_asset_is_published(): void
    {
        $this->assertFileExists(public_path('images/studysmart-logo.svg'));
        $this->assertFileExists(public_path('favicon.svg'));
    }
}
