<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Mail\StudySmart\StudySmartTemplateMail;
use App\Models\StudySmart\AuditLog;
use App\Models\User;
use App\Services\StudySmart\Auth\LoginThrottle;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartPhaseFourTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
    }

    private function user(string $role, string $email): User
    {
        return User::query()->create(['name' => ucfirst($role), 'email' => $email, 'password' => 'x', 'role' => $role]);
    }

    public function test_only_users_with_the_users_permission_can_manage_staff(): void
    {
        Sanctum::actingAs($this->user('content_manager', 'cm@example.test'));
        $this->getJson('/api/v1/studysmart/admin/staff/users')->assertForbidden();
        $this->postJson('/api/v1/studysmart/admin/staff/users', ['name' => 'X', 'email' => 'x@example.test', 'role' => 'admin'])->assertForbidden();

        Sanctum::actingAs($this->user('admin', 'admin@example.test'));
        $this->getJson('/api/v1/studysmart/admin/staff/users')->assertOk();
    }

    public function test_staff_invitation_creates_the_account_and_emails_a_set_password_link(): void
    {
        Sanctum::actingAs($this->user('admin', 'admin@example.test'));

        $this->postJson('/api/v1/studysmart/admin/staff/users', ['name' => 'Priya', 'email' => 'priya@example.test', 'role' => 'content_manager'])
            ->assertCreated()->assertJsonPath('data.role', 'content_manager');

        $this->assertDatabaseHas('users', ['email' => 'priya@example.test', 'role' => 'content_manager']);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => 'priya@example.test']);
        Mail::assertSent(StudySmartTemplateMail::class, fn ($m) => $m->hasTo('priya@example.test') && str_contains((string) $m->envelope()->subject, 'Content manager'));
        $this->assertDatabaseHas('ss_audit_logs', ['action' => 'user.invited']);
    }

    public function test_the_last_administrator_cannot_be_demoted(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        Sanctum::actingAs($admin);

        $this->putJson("/api/v1/studysmart/admin/staff/users/{$admin->id}/role", ['role' => 'student'])
            ->assertStatus(422)->assertJsonValidationErrors('role');
        $this->assertSame('admin', $admin->fresh()->role);

        $second = $this->user('admin', 'second@example.test');
        $this->putJson("/api/v1/studysmart/admin/staff/users/{$second->id}/role", ['role' => 'content_manager'])->assertOk();
        $this->assertDatabaseHas('ss_audit_logs', ['action' => 'user.role_changed', 'subject_key' => (string) $second->id]);
    }

    public function test_unknown_roles_are_rejected(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        Sanctum::actingAs($admin);
        $student = $this->user('student', 'student@example.test');

        $this->putJson("/api/v1/studysmart/admin/staff/users/{$student->id}/role", ['role' => 'superuser'])->assertStatus(422);
    }

    public function test_unlock_clears_the_failed_sign_in_lock(): void
    {
        $student = $this->user('student', 'stu@example.test');
        for ($i = 0; $i < LoginThrottle::MAX_ATTEMPTS; $i++) {
            LoginThrottle::failed('stu@example.test');
        }
        $this->assertTrue(RateLimiter::tooManyAttempts(LoginThrottle::key('stu@example.test'), LoginThrottle::MAX_ATTEMPTS));

        Sanctum::actingAs($this->user('admin', 'admin@example.test'));
        $this->postJson("/api/v1/studysmart/admin/staff/users/{$student->id}/unlock")->assertOk()->assertJsonPath('data.was_locked', true);

        $this->assertFalse(RateLimiter::tooManyAttempts(LoginThrottle::key('stu@example.test'), LoginThrottle::MAX_ATTEMPTS));
    }

    public function test_audit_log_is_readable_by_administrators_only_and_filters_by_action(): void
    {
        $admin = $this->user('admin', 'admin@example.test');
        Sanctum::actingAs($this->user('content_manager', 'cm@example.test'));
        $this->getJson('/api/v1/studysmart/admin/staff/audit-logs')->assertForbidden();

        Sanctum::actingAs($admin);
        \App\Services\StudySmart\Audit\AuditLogger::record($admin, 'site_setting.updated', null, ['x' => [1, 2]]);
        \App\Services\StudySmart\Audit\AuditLogger::record($admin, 'user.role_changed', null, ['role' => ['student', 'admin']]);

        $rows = $this->getJson('/api/v1/studysmart/admin/staff/audit-logs?action=user.')->assertOk()->json('data');
        $this->assertCount(1, $rows);
        $this->assertSame('user.role_changed', $rows[0]['action']);
        $this->assertSame('Admin', $rows[0]['actor']['name']);
        $this->assertSame(2, AuditLog::query()->count());
    }

    public function test_roles_endpoint_lists_permissions_for_the_reference_panel(): void
    {
        Sanctum::actingAs($this->user('admin', 'admin@example.test'));
        $roles = collect($this->getJson('/api/v1/studysmart/admin/staff/roles')->assertOk()->json('data'))->keyBy('key');

        $this->assertCount(5, $roles['admin']['permissions']);
        $this->assertCount(1, $roles['student']['permissions']);
    }
}
