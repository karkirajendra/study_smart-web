<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\StudentProfile;
use App\Models\User;
use App\Services\StudySmart\Auth\LoginThrottle;
use App\Services\StudySmart\Auth\TwoFactorService;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Support\StudySmart\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Sign-in, two-factor challenge, registration, email verification and password reset for students.
 */
class AuthController extends Controller
{
    private const MFA_USER = 'studysmart.mfa.user_id';

    private const MFA_REMEMBER = 'studysmart.mfa.remember';

    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function showLogin(): Response
    {
        return Inertia::render('auth/Login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        LoginThrottle::assertNotLocked($credentials['email']);

        $user = User::query()->where('email', $credentials['email'])->first();
        if ($user === null || ! Hash::check($credentials['password'], $user->password)) {
            LoginThrottle::failed($credentials['email'], $user?->name);
            throw ValidationException::withMessages(['email' => ['These credentials do not match our records.']]);
        }
        LoginThrottle::clear($credentials['email']);
        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email' => ['Please verify your email address first. Check your inbox, or request a new link.']]);
        }

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put(self::MFA_USER, $user->id);
            $request->session()->put(self::MFA_REMEMBER, (bool) ($credentials['remember'] ?? false));

            return redirect()->route('studysmart.two-factor');
        }

        return $this->signIn($request, $user, (bool) ($credentials['remember'] ?? false));
    }

    public function showTwoFactor(Request $request): Response|RedirectResponse
    {
        if (! $request->session()->has(self::MFA_USER)) {
            return redirect()->route('studysmart.login');
        }

        return Inertia::render('auth/TwoFactorChallenge');
    }

    public function twoFactor(Request $request): RedirectResponse
    {
        $user = User::query()->find($request->session()->get(self::MFA_USER));
        if ($user === null) {
            return redirect()->route('studysmart.login');
        }

        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $ok = filled($data['recovery_code'] ?? null)
            ? $this->twoFactor->consumeRecoveryCode($user, (string) $data['recovery_code'])
            : $this->twoFactor->verifyCode($user, (string) ($data['code'] ?? ''));

        if (! $ok) {
            throw ValidationException::withMessages(['code' => ['That code is not correct or has already been used.']]);
        }

        $remember = (bool) $request->session()->pull(self::MFA_REMEMBER, false);
        $request->session()->forget(self::MFA_USER);

        return $this->signIn($request, $user, $remember);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('studysmart.login');
    }

    public function showRegister(): Response
    {
        return Inertia::render('auth/Register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => PasswordRules::new(),
            'timezone' => ['nullable', 'timezone'],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => User::ROLE_STUDENT,
            'timezone' => $data['timezone'] ?? 'UTC',
        ]);
        StudentProfile::query()->create(['user_id' => $user->id]);
        $user->sendEmailVerificationNotification();

        return redirect()->route('studysmart.login')
            ->with('status', 'Account created. We have sent a verification link to your email.');
    }

    public function verifyEmail(Request $request, User $user, string $hash): RedirectResponse
    {
        if (! hash_equals(sha1((string) $user->email), $hash)) {
            abort(403);
        }
        if (! $user->hasVerifiedEmail()) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        return redirect()->route('studysmart.login')->with('status', 'Email verified. You can sign in now.');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        $email = (string) $request->validate(['email' => ['required', 'email']])['email'];
        $user = User::query()->where('email', $email)->whereNull('email_verified_at')->first();
        $user?->sendEmailVerificationNotification();

        // Same response whether or not the address exists, so the form cannot reveal accounts.
        return back()->with('status', 'If that account is waiting for verification, a new link is on its way.');
    }

    public function showForgotPassword(): Response
    {
        return Inertia::render('auth/ForgotPassword');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::broker('users')->sendResetLink(['email' => $request->string('email')->toString()]);

        return back()->with('status', 'If an account exists for that email, a reset link is on its way.');
    }

    public function showResetPassword(Request $request, string $token): Response
    {
        return Inertia::render('auth/ResetPassword', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => PasswordRules::new(),
        ]);

        $status = Password::broker('users')->reset(
            ['email' => $data['email'], 'password' => $data['password'], 'password_confirmation' => $request->input('password_confirmation'), 'token' => $data['token']],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
                EmailTemplates::send('auth.password_changed', (string) $user->email, [
                    'name' => $user->name,
                    'changed_at' => now($user->timezone ?? 'UTC')->format('j M Y, H:i T'),
                ]);
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        return redirect()->route('studysmart.login')->with('status', 'Your password has been reset. Sign in with the new one.');
    }

    private function signIn(Request $request, User $user, bool $remember): RedirectResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('studysmart.dashboard'));
    }
}
