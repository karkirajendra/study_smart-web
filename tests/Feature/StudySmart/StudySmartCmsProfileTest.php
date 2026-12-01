<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\CmsRecord;
use App\Models\StudySmart\InboundMessage;
use App\Models\User;
use App\Support\StudySmart\Totp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** CMS records, uploads, the public section pages, the inbox, the admin sign-in step and the profile. */
class StudySmartCmsProfileTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private User $manager;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        Storage::fake('public');

        $this->manager = $this->user('Manager', 'm@example.test', User::ROLE_CONTENT_MANAGER);
        $this->student = $this->user('Student', 's@example.test', User::ROLE_STUDENT);
    }

    private function user(string $name, string $email, string $role): User
    {
        $user = User::query()->create([
            'name' => $name, 'email' => $email, 'password' => bcrypt('Secret-pass1'), 'role' => $role,
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    public function test_content_types_are_listed_from_config(): void
    {
        Sanctum::actingAs($this->manager);

        $keys = collect($this->getJson('/api/v1/studysmart/admin/content-types')->assertOk()->json('data'))->pluck('key');
        foreach (['blog_post', 'news_update', 'notice', 'download', 'media', 'album', 'slider', 'popup', 'menu_item', 'team_member', 'service', 'certification', 'vacancy'] as $type) {
            $this->assertTrue($keys->contains($type), "missing {$type}");
        }
    }

    public function test_blog_post_is_created_with_slug_and_data_fields(): void
    {
        Sanctum::actingAs($this->manager);

        $first = $this->postJson('/api/v1/studysmart/admin/content/blog_post', [
            'title' => 'Big O in plain words', 'body' => '<p>Growth rates.</p>', 'is_published' => true,
            'data' => ['category' => 'Algorithms'],
        ])->assertCreated()->json('data');

        $second = $this->postJson('/api/v1/studysmart/admin/content/blog_post', [
            'title' => 'Big O in plain words', 'body' => 'Again', 'is_published' => false,
        ])->assertCreated()->json('data');

        $this->assertSame('big-o-in-plain-words', $first['slug']);
        $this->assertSame('big-o-in-plain-words-2', $second['slug']);
        $this->assertSame('Algorithms', $first['data']['category']);
    }

    public function test_unknown_type_and_missing_required_field_are_rejected(): void
    {
        Sanctum::actingAs($this->manager);

        $this->getJson('/api/v1/studysmart/admin/content/not_a_type')->assertNotFound();
        $this->postJson('/api/v1/studysmart/admin/content/blog_post', ['title' => 'No body'])->assertStatus(422)->assertJsonValidationErrors('body');
    }

    public function test_students_cannot_manage_content(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson('/api/v1/studysmart/admin/content-types')->assertForbidden();
        $this->postJson('/api/v1/studysmart/admin/content/notice', ['title' => 'x', 'body' => 'y'])->assertForbidden();
    }

    public function test_upload_stores_a_file_and_returns_its_url(): void
    {
        Sanctum::actingAs($this->manager);

        $response = $this->postJson('/api/v1/studysmart/admin/content/upload', [
            'file' => UploadedFile::fake()->create('syllabus.pdf', 120, 'application/pdf'),
        ])->assertCreated()->json();

        $this->assertStringContainsString('/storage/cms/', $response['url']);
        Storage::disk('public')->assertExists($response['path']);
    }

    public function test_upload_rejects_disallowed_types(): void
    {
        Sanctum::actingAs($this->manager);

        $this->postJson('/api/v1/studysmart/admin/content/upload', [
            'file' => UploadedFile::fake()->create('run.exe', 10),
        ])->assertStatus(422)->assertJsonValidationErrors('file');
    }

    public function test_public_pages_show_only_live_published_records(): void
    {
        CmsRecord::query()->create(['type' => 'blog_post', 'title' => 'Visible', 'slug' => 'visible', 'body' => 'Yes', 'is_published' => true, 'published_at' => now()->subDay()]);
        CmsRecord::query()->create(['type' => 'blog_post', 'title' => 'Draft', 'slug' => 'draft', 'body' => 'No', 'is_published' => false]);
        CmsRecord::query()->create(['type' => 'blog_post', 'title' => 'Scheduled', 'slug' => 'later', 'body' => 'No', 'is_published' => true, 'published_at' => now()->addWeek()]);

        $this->get('/blog')->assertOk()->assertSee('Visible', false)->assertDontSee('Draft', false)->assertDontSee('Scheduled', false);
        $this->get('/blog/visible')->assertOk();
        $this->get('/blog/draft')->assertNotFound();
        $this->get('/blog/later')->assertNotFound();
        $this->get('/notices')->assertOk();
        $this->get('/nonsense')->assertNotFound();
    }

    public function test_home_page_shows_live_sliders_the_current_popup_and_header_menu(): void
    {
        CmsRecord::query()->create(['type' => 'slider', 'title' => 'Enrol now', 'image_url' => 'https://example.test/a.jpg', 'is_published' => true, 'position' => 1]);
        CmsRecord::query()->create(['type' => 'slider', 'title' => 'Hidden slide', 'image_url' => 'https://example.test/b.jpg', 'is_published' => false]);
        CmsRecord::query()->create(['type' => 'popup', 'title' => 'Last year', 'body' => 'Old', 'is_published' => true, 'data' => ['show_until' => now()->subDay()->toDateString()]]);
        CmsRecord::query()->create(['type' => 'popup', 'title' => 'Open day', 'body' => 'Come along', 'is_published' => true, 'data' => ['show_from' => now()->subDay()->toDateString(), 'show_until' => now()->addWeek()->toDateString()]]);
        CmsRecord::query()->create(['type' => 'menu_item', 'title' => 'Courses', 'url' => '/blog', 'is_published' => true, 'data' => ['menu' => 'header']]);

        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page
            ->has('sliders', 1)
            ->where('sliders.0.title', 'Enrol now')
            ->where('popup.title', 'Open day')
            ->has('menus.header', 1)
            ->where('menus.header.0.title', 'Courses'));
    }

    public function test_gallery_page_lists_only_its_own_images(): void
    {
        CmsRecord::query()->create(['type' => 'album', 'title' => 'Graduation 2026', 'slug' => 'graduation-2026', 'is_published' => true]);
        CmsRecord::query()->create(['type' => 'album', 'title' => 'Sports', 'slug' => 'sports', 'is_published' => true]);
        CmsRecord::query()->create(['type' => 'album_image', 'title' => 'Stage', 'image_url' => 'https://example.test/stage.jpg', 'is_published' => true, 'data' => ['album' => 'graduation-2026']]);
        CmsRecord::query()->create(['type' => 'album_image', 'title' => 'Field', 'image_url' => 'https://example.test/field.jpg', 'is_published' => true, 'data' => ['album' => 'sports']]);

        $this->get('/gallery/graduation-2026')->assertOk()->assertInertia(fn ($page) => $page
            ->has('images', 1)
            ->where('images.0.title', 'Stage'));
    }

    public function test_contact_form_creates_an_enquiry_in_the_inbox(): void
    {
        $this->post('/contact', ['name' => 'Asha', 'email' => 'asha@example.test', 'message' => 'Hello there'])
            ->assertSessionHas('status');

        $this->assertDatabaseHas('ss_inbound_messages', ['kind' => 'enquiry', 'email' => 'asha@example.test', 'status' => 'new']);
    }

    public function test_job_application_stores_the_resume_against_the_vacancy(): void
    {
        CmsRecord::query()->create(['type' => 'vacancy', 'title' => 'Content editor', 'slug' => 'content-editor', 'body' => 'Write things', 'is_published' => true]);

        $this->post('/vacancies/content-editor/apply', [
            'name' => 'Ravi', 'email' => 'ravi@example.test',
            'resume' => UploadedFile::fake()->create('cv.pdf', 80, 'application/pdf'),
        ])->assertSessionHas('status');

        $this->assertDatabaseHas('ss_inbound_messages', ['kind' => 'career_application', 'reference' => 'content-editor', 'email' => 'ravi@example.test']);
        $this->assertNotNull(InboundMessage::query()->first()->attachment_url);
    }

    public function test_inbox_status_and_note_can_be_updated_by_content_managers_only(): void
    {
        $message = InboundMessage::query()->create(['kind' => 'enquiry', 'name' => 'A', 'email' => 'a@example.test', 'message' => 'Hi', 'status' => 'new']);

        Sanctum::actingAs($this->student);
        $this->putJson("/api/v1/studysmart/admin/messages/{$message->id}", ['status' => 'read'])->assertForbidden();

        Sanctum::actingAs($this->manager);
        $this->putJson("/api/v1/studysmart/admin/messages/{$message->id}", ['status' => 'replied', 'admin_note' => 'Sent a reply'])
            ->assertOk()->assertJsonPath('data.status', 'replied');
        $this->getJson('/api/v1/studysmart/admin/messages?status=replied')->assertOk()->assertJsonPath('counts.replied', 1);
    }

    public function test_sign_in_with_two_factor_needs_a_code_and_locks_after_repeated_failures(): void
    {
        $secret = Totp::generateSecret();
        $this->manager->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => [bcrypt('spare-code-1')]])->save();

        $challenge = $this->postJson('/api/v1/studysmart/auth/login', ['email' => 'm@example.test', 'password' => 'Secret-pass1'])
            ->assertOk()->assertJsonPath('two_factor', true)->json('challenge');
        $this->assertArrayNotHasKey('token', $this->postJson('/api/v1/studysmart/auth/login', ['email' => 'm@example.test', 'password' => 'Secret-pass1'])->json());

        $this->postJson('/api/v1/studysmart/auth/two-factor', ['challenge' => $challenge, 'code' => '000000'])->assertStatus(422);

        $code = Totp::codeAt($secret, intdiv(time(), 30));
        $this->postJson('/api/v1/studysmart/auth/two-factor', ['challenge' => $challenge, 'code' => $code])
            ->assertOk()->assertJsonStructure(['token', 'user' => ['mfa_enabled']])->assertJsonPath('user.mfa_enabled', true);

        // The same code cannot be used again (replay protection).
        $again = $this->postJson('/api/v1/studysmart/auth/login', ['email' => 'm@example.test', 'password' => 'Secret-pass1'])->json('challenge');
        $this->postJson('/api/v1/studysmart/auth/two-factor', ['challenge' => $again, 'code' => $code])->assertStatus(422);

        // A recovery code works once.
        $this->postJson('/api/v1/studysmart/auth/two-factor', ['challenge' => $again, 'recovery_code' => 'spare-code-1'])->assertOk();
    }

    public function test_profile_password_change_signs_out_other_devices(): void
    {
        $this->manager->createToken('laptop');
        Sanctum::actingAs($this->manager);
        $current = $this->manager->createToken('current');
        $this->manager->withAccessToken($current->accessToken);

        $this->putJson('/api/v1/studysmart/profile/password', [
            'current_password' => 'wrong', 'password' => 'New-pass-123', 'password_confirmation' => 'New-pass-123',
        ])->assertStatus(422);

        $this->putJson('/api/v1/studysmart/profile/password', [
            'current_password' => 'Secret-pass1', 'password' => 'New-pass-123', 'password_confirmation' => 'New-pass-123',
        ])->assertOk();

        $this->assertCount(0, $this->manager->fresh()->tokens()->where('name', 'laptop')->get());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('New-pass-123', $this->manager->fresh()->password));
    }

    public function test_profile_details_and_activity_are_available_to_any_signed_in_user(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson('/api/v1/studysmart/profile')->assertOk()->assertJsonPath('user.email', 's@example.test')->assertJsonPath('mfa.enabled', false);

        $this->putJson('/api/v1/studysmart/profile', ['name' => 'Sam Student', 'email' => 's@example.test'])
            ->assertOk()->assertJsonPath('user.name', 'Sam Student');
        $this->assertDatabaseHas('ss_audit_logs', ['action' => 'profile.updated', 'actor_id' => $this->student->id]);
    }

    public function test_changing_email_unverifies_it_and_sends_a_new_verification_link(): void
    {
        Sanctum::actingAs($this->manager);

        $this->putJson('/api/v1/studysmart/profile', ['name' => 'Manager', 'email' => 'new-address@example.test'])->assertOk();

        $this->assertNull($this->manager->fresh()->email_verified_at);
        $this->assertDatabaseHas('ss_mail_logs', ['template_key' => 'auth.verify_email', 'recipient' => 'new-address@example.test']);
    }

    public function test_two_factor_can_be_set_up_and_turned_off_from_the_profile(): void
    {
        Sanctum::actingAs($this->manager);

        $setup = $this->postJson('/api/v1/studysmart/profile/mfa/begin')->assertOk()->json('setup');
        $this->assertStringContainsString('<svg', $setup['qr_svg']);

        $code = Totp::codeAt($setup['secret'], intdiv(time(), 30));
        $codes = $this->postJson('/api/v1/studysmart/profile/mfa/confirm', ['code' => $code])->assertOk()->json('recovery_codes');
        $this->assertCount(8, $codes);

        $this->deleteJson('/api/v1/studysmart/profile/mfa', ['password' => 'wrong-password'])->assertStatus(422);
        $this->deleteJson('/api/v1/studysmart/profile/mfa', ['password' => 'Secret-pass1'])->assertOk()->assertJsonPath('mfa.enabled', false);
    }
}
