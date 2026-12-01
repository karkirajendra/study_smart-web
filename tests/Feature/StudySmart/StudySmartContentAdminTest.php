<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Mail\StudySmart\StudySmartTemplateMail;
use App\Models\StudySmart\CmsPage;
use App\Models\User;
use App\Services\StudySmart\Mail\EmailTemplates;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartContentAdminTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
    }

    public function test_email_template_override_is_used_and_reset_restores_default(): void
    {
        $manager = User::query()->create(['name' => 'M', 'email' => 'm@example.test', 'password' => 'x', 'role' => 'content_manager']);
        Sanctum::actingAs($manager);

        $this->getJson('/api/v1/studysmart/admin/email-templates')->assertOk()
            ->assertJsonFragment(['key' => 'auth.password_reset', 'customised' => false]);

        $this->putJson('/api/v1/studysmart/admin/email-templates/auth.password_reset', [
            'subject' => 'Reset for {{name}}', 'body' => '<p>Go to {{url}}</p>',
        ])->assertOk();

        $rendered = EmailTemplates::render('auth.password_reset', ['name' => 'Asha', 'url' => 'https://x.test/r']);
        $this->assertSame('Reset for Asha', $rendered['subject']);
        $this->assertStringContainsString('Go to https://x.test/r', $rendered['html']);

        $this->deleteJson('/api/v1/studysmart/admin/email-templates/auth.password_reset')->assertOk();
        $this->assertStringContainsString('Reset your StudySmart password', EmailTemplates::render('auth.password_reset', ['name' => 'A', 'url' => 'u'])['subject'] ?? '');
    }

    public function test_template_variables_are_escaped(): void
    {
        $rendered = EmailTemplates::render('auth.password_changed', ['name' => '<script>x</script>', 'changed_at' => 'now']);
        $this->assertStringNotContainsString('<script>x</script>', $rendered['html']);
    }

    public function test_cms_pages_are_managed_by_content_managers_only(): void
    {
        $student = User::query()->create(['name' => 'S', 'email' => 's@example.test', 'password' => 'x', 'role' => 'student']);
        Sanctum::actingAs($student);
        $this->postJson('/api/v1/studysmart/admin/cms-pages', ['title' => 'FAQ', 'body' => 'x'])->assertForbidden();

        Sanctum::actingAs(User::query()->create(['name' => 'M', 'email' => 'm@example.test', 'password' => 'x', 'role' => 'content_manager']));
        $page = $this->postJson('/api/v1/studysmart/admin/cms-pages', ['title' => 'About us', 'body' => '<p>Hi</p>', 'is_published' => true])
            ->assertCreated()->json('data');
        $this->assertSame('about-us', $page['slug']);
        $this->assertDatabaseHas('ss_cms_pages', ['slug' => 'about-us', 'is_published' => true]);
        $this->assertSame(1, CmsPage::query()->count());
    }
}
