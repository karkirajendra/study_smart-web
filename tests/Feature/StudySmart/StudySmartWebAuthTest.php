<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Mail\StudySmart\StudySmartTemplateMail;
use App\Models\User;
use App\Support\StudySmart\Totp;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class StudySmartWebAuthTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private const PASSWORD = 'Correct-horse-42';

    private const NEW_PASSWORD = 'Brand-new-pass-7';

    /** Inertia JSON requests avoid needing a built Vite manifest in tests. */
    private const INERTIA = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html, application/xhtml+xml'];

    /** Inertia compares asset versions on GET; the test must send the same version the app serves. */
    private function inertia(): array
    {
        return self::INERTIA + ['X-Inertia-Version' => (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'))];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
    }

    private function student(array $overrides = []): User
    {
        $user = User::query()->create(array_merge([
            'name' => 'Asha',
            'email' => 'asha@example.test',
            'password' => self::PASSWORD,
            'role' => User::ROLE_STUDENT,
            'timezone' => 'UTC',
        ], $overrides));
        // Not mass-assignable on purpose; verification is set the same way the verify route sets it.
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user->fresh();
    }

    public function test_register_sends_verification_and_blocks_login_until_verified(): void
    {
        $this->withHeaders($this->inertia())->post('/studysmart/register', [
            'name' => 'Ravi', 'email' => 'ravi@example.test', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD,
        ])->assertRedirect();

        Mail::assertSent(StudySmartTemplateMail::class, fn ($mail) => $mail->hasTo('ravi@example.test'));

        $user = User::query()->where('email', 'ravi@example.test')->firstOrFail();
        $this->post('/studysmart/login', ['email' => 'ravi@example.test', 'password' => self::PASSWORD])
            ->assertSessionHasErrors('email');
        $this->assertGuest('web');

        // Signed verification link
        $url = \URL::temporarySignedRoute('studysmart.verify', now()->addHour(), ['user' => $user->id, 'hash' => sha1('ravi@example.test')]);
        $this->get($url)->assertRedirect(route('studysmart.login'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_link_with_tampered_hash_is_rejected(): void
    {
        $user = User::query()->create(['name' => 'X', 'email' => 'x@example.test', 'password' => self::PASSWORD, 'role' => 'student']);
        $url = \URL::temporarySignedRoute('studysmart.verify', now()->addHour(), ['user' => $user->id, 'hash' => 'tampered']);

        $this->get($url)->assertForbidden();
    }

    public function test_student_dashboard_requires_sign_in(): void
    {
        $this->withHeaders($this->inertia())->get('/studysmart')->assertRedirect(route('studysmart.login'));
    }

    public function test_change_password_checks_current_password_and_sends_notice(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');

        $this->withHeaders($this->inertia())->post('/studysmart/security/password', [
            'current_password' => 'wrong-one', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertSessionHasErrors('current_password');

        $this->withHeaders($this->inertia())->post('/studysmart/security/password', [
            'current_password' => self::PASSWORD, 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect();

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
        Mail::assertSent(StudySmartTemplateMail::class, fn ($m) => $m->hasTo('asha@example.test'));
    }

    public function test_password_reset_with_broker_token(): void
    {
        $user = $this->student();
        $token = Password::broker('users')->createToken($user);

        $this->post('/studysmart/reset-password', [
            'token' => $token, 'email' => 'asha@example.test', 'password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD,
        ])->assertRedirect(route('studysmart.login'));

        $this->assertTrue(Hash::check(self::NEW_PASSWORD, $user->fresh()->password));
    }

    public function test_two_factor_enrolment_login_challenge_and_replay_protection(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');

        $this->withHeaders($this->inertia())->post('/studysmart/security/mfa/begin')->assertRedirect();
        $secret = $user->fresh()->two_factor_secret;
        $this->assertNotNull($secret);

        $this->withHeaders($this->inertia())->post('/studysmart/security/mfa/confirm', ['code' => Totp::codeAt($secret, intdiv(time(), 30))])
            ->assertRedirect();
        $user = $user->fresh();
        $this->assertTrue($user->hasTwoFactorEnabled());
        $this->assertCount(8, $user->two_factor_recovery_codes);

        // Sign out, then sign in: password accepted, but a second factor is required.
        auth('web')->logout();
        $this->flushSession();
        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD])
            ->assertRedirect(route('studysmart.two-factor'));
        $this->assertGuest('web');

        // The enrolment code used the current 30-second step, so the sign-in uses the next one.
        $code = Totp::codeAt($secret, intdiv(time(), 30) + 1);
        $this->post('/studysmart/two-factor', ['code' => $code])->assertRedirect();
        $this->assertAuthenticated('web');

        auth('web')->logout();
        $this->flushSession();
        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD]);
        $this->post('/studysmart/two-factor', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_recovery_code_signs_in_once(): void
    {
        $user = $this->student();
        $service = app(\App\Services\StudySmart\Auth\TwoFactorService::class);
        $secret = Totp::generateSecret();
        $user->forceFill(['two_factor_secret' => $secret])->save();
        $codes = $service->confirm($user->fresh(), Totp::codeAt($secret, intdiv(time(), 30)));

        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD]);
        $this->post('/studysmart/two-factor', ['recovery_code' => $codes[0]])->assertRedirect();
        $this->assertCount(7, $user->fresh()->two_factor_recovery_codes);

        auth('web')->logout();
        $this->flushSession();
        $this->post('/studysmart/login', ['email' => 'asha@example.test', 'password' => self::PASSWORD]);
        $this->post('/studysmart/two-factor', ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
    }

    public function test_disabling_two_factor_requires_the_password(): void
    {
        $user = $this->student();
        $user->forceFill(['two_factor_secret' => Totp::generateSecret(), 'two_factor_confirmed_at' => now()])->save();
        $this->actingAs($user, 'web');

        $this->withHeaders($this->inertia())->delete('/studysmart/security/mfa', ['password' => 'nope'])
            ->assertSessionHasErrors('password');
        $this->assertTrue($user->fresh()->hasTwoFactorEnabled());

        $this->withHeaders($this->inertia())->delete('/studysmart/security/mfa', ['password' => self::PASSWORD])->assertRedirect();
        $this->assertFalse($user->fresh()->hasTwoFactorEnabled());
    }
}
