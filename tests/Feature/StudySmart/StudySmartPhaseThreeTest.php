<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Mail\StudySmart\StudySmartTemplateMail;
use App\Models\StudySmart\AppNotification;
use App\Models\StudySmart\StudentProfile;
use App\Models\User;
use App\Services\StudySmart\Auth\DataExportService;
use App\Services\StudySmart\Auth\LoginThrottle;
use App\Services\StudySmart\Auth\TwoFactorService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class StudySmartPhaseThreeTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private const PASSWORD = 'Correct-horse-42';

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
    }

    private function student(string $email = 'asha@example.test'): User
    {
        $user = User::query()->create(['name' => 'Asha', 'email' => $email, 'password' => self::PASSWORD, 'role' => 'student', 'timezone' => 'UTC']);
        $user->forceFill(['email_verified_at' => now()])->save();
        StudentProfile::query()->create(['user_id' => $user->id]);

        return $user->fresh();
    }

    private function fakeSession(User $user, string $id, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120'): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $user->id, 'ip_address' => '10.0.0.1', 'user_agent' => $agent, 'payload' => '', 'last_activity' => time()]);
    }

    public function test_five_wrong_passwords_lock_the_account_and_tell_the_student_once(): void
    {
        $this->student();
        for ($i = 0; $i < LoginThrottle::MAX_ATTEMPTS; $i++) {
            $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => 'wrong-guess'])->assertSessionHasErrors('email');
        }

        // Even the right password is refused while locked.
        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors(['email' => 'This account is temporarily locked after too many failed attempts. Try again in 15 minute(s), or reset your password.']);
        $this->assertGuest('web');

        Mail::assertSent(StudySmartTemplateMail::class, 1);
    }

    public function test_a_successful_sign_in_clears_the_failure_count(): void
    {
        $this->student();
        for ($i = 0; $i < LoginThrottle::MAX_ATTEMPTS - 1; $i++) {
            $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => 'wrong-guess']);
        }
        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD]);
        $this->assertFalse(\Illuminate\Support\Facades\RateLimiter::tooManyAttempts(LoginThrottle::key('asha@example.test'), LoginThrottle::MAX_ATTEMPTS));
    }

    public function test_authenticator_set_up_includes_a_server_rendered_qr_code(): void
    {
        $user = $this->student();
        $setup = app(TwoFactorService::class)->begin($user);

        $this->assertStringContainsString('<svg', $setup['qr_svg']);
        $this->assertStringStartsWith('otpauth://totp/', $setup['otpauth_uri']);
    }

    public function test_sessions_are_listed_by_device_and_can_be_revoked_one_by_one(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');
        $this->fakeSession($user, 'other-session-id', 'Mozilla/5.0 (iPhone) Safari/605');
        $this->fakeSession($user, 'third-session-id', 'Mozilla/5.0 (X11; Linux) Firefox/120');

        $page = $this->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => $this->inertiaVersion()])
            ->get('/studysmart/security/sessions')->assertOk()->json();
        $devices = collect($page['props']['sessions'])->pluck('device')->all();
        $this->assertContains('Safari on iOS', $devices);
        $this->assertContains('Firefox on Linux', $devices);

        $key = sha1('other-session-id');
        $this->withHeaders($this->inertiaHeaders())->delete("/studysmart/security/sessions/{$key}")->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'other-session-id']);
        $this->assertDatabaseHas('sessions', ['id' => 'third-session-id']);
    }

    public function test_signing_out_other_devices_needs_the_password(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');
        $this->fakeSession($user, 'stale-session');

        $this->withHeaders($this->inertiaHeaders())->post('/studysmart/security/sessions/others', ['password' => 'nope'])->assertSessionHasErrors('password');
        $this->assertDatabaseHas('sessions', ['id' => 'stale-session']);

        $this->withHeaders($this->inertiaHeaders())->post('/studysmart/security/sessions/others', ['password' => self::PASSWORD])->assertRedirect();
        $this->assertDatabaseMissing('sessions', ['id' => 'stale-session']);
    }

    public function test_changing_the_password_signs_out_other_devices(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');
        $this->fakeSession($user, 'old-laptop');

        $this->withHeaders($this->inertiaHeaders())->post('/studysmart/security/password', [
            'current_password' => self::PASSWORD, 'password' => 'Brand-new-pass-7', 'password_confirmation' => 'Brand-new-pass-7',
        ])->assertRedirect();

        $this->assertDatabaseMissing('sessions', ['id' => 'old-laptop']);
    }

    public function test_data_export_contains_own_data_and_no_secrets(): void
    {
        $user = $this->student();
        $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
        $other = $this->student('other@example.test');
        AppNotification::query()->create(['user_id' => $other->id, 'type' => 'plan', 'title' => 'Not yours']);
        AppNotification::query()->create(['user_id' => $user->id, 'type' => 'plan', 'title' => 'Yours']);

        $export = app(DataExportService::class)->forUser($user->fresh());
        $json = json_encode($export);

        $this->assertSame('asha@example.test', $export['account']['email']);
        $this->assertTrue($export['account']['two_factor_enabled']);
        $this->assertSame(['Yours'], $export['notifications']->pluck('title')->all());
        $this->assertStringNotContainsString('JBSWY3DPEHPK3PXP', $json);
        $this->assertStringNotContainsString('password', strtolower(json_encode($export['account'])));
    }

    public function test_export_endpoint_downloads_json(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');
        $response = $this->get('/studysmart/account/export')->assertOk();
        $this->assertStringContainsString('attachment; filename="studysmart-data-', $response->headers->get('Content-Disposition'));
    }

    public function test_account_deletion_needs_the_password_and_removes_study_data(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');

        $this->withHeaders($this->inertiaHeaders())->delete('/studysmart/account', ['password' => 'nope', 'confirm' => 'DELETE'])
            ->assertSessionHasErrors('password');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->withHeaders($this->inertiaHeaders())->delete('/studysmart/account', ['password' => self::PASSWORD, 'confirm' => 'DELETE'])
            ->assertRedirect(route('studysmart.login'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('ss_student_profiles', ['user_id' => $user->id]);
        $this->assertDatabaseHas('ss_audit_logs', ['action' => 'account.deleted']);
    }

    public function test_registration_creates_the_study_profile(): void
    {
        $this->withHeaders($this->inertiaHeaders())->post('/studysmart/register', [
            'name' => 'Ravi', 'email' => 'ravi@example.test', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertRedirect();

        $user = User::query()->where('email', 'ravi@example.test')->firstOrFail();
        $this->assertDatabaseHas('ss_student_profiles', ['user_id' => $user->id, 'reminders_enabled' => true]);
    }

    private function inertiaVersion(): string
    {
        return (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'));
    }

    /** @return array<string, string> */
    private function inertiaHeaders(): array
    {
        return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => $this->inertiaVersion()];
    }
}
