<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudySmart\Auth\TwoFactorService;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Support\StudySmart\PasswordRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Change password and two-factor management for a signed-in student.
 */
class SecurityController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function show(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('Security', [
            'mfa' => [
                'enabled' => $user->hasTwoFactorEnabled(),
                'recovery_codes_left' => count($user->two_factor_recovery_codes ?? []),
                'setup' => $request->session()->get('mfa_setup'),
                'recovery_codes' => $request->session()->get('recovery_codes'),
            ],
        ]);
    }

    public function changePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => PasswordRules::new(),
        ]);

        $user = $request->user();
        $user->forceFill(['password' => $data['password']])->save();
        $request->session()->regenerate();
        // A new password signs out every other device.
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())->delete();
        $this->notify($user, 'auth.password_changed');

        return back()->with('status', 'Your password has been changed.');
    }

    public function mfaBegin(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            return back()->with('status', 'Two-factor authentication is already on.');
        }

        return back()->with('mfa_setup', $this->twoFactor->begin($user));
    }

    public function mfaConfirm(Request $request): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        $codes = $this->twoFactor->confirm($user, $data['code']);
        $this->notify($user, 'auth.mfa_enabled');

        return back()->with('recovery_codes', $codes)->with('status', 'Two-factor authentication is on.');
    }

    public function mfaRecoveryCodes(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertPassword($request, $user);
        if (! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages(['password' => ['Turn on two-factor authentication first.']]);
        }

        return back()->with('recovery_codes', $this->twoFactor->regenerateRecoveryCodes($user));
    }

    public function mfaDisable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $this->assertPassword($request, $user);
        $this->twoFactor->disable($user);
        $this->notify($user, 'auth.mfa_disabled');

        return back()->with('status', 'Two-factor authentication is off.');
    }

    private function assertPassword(Request $request, User $user): void
    {
        $password = (string) $request->validate(['password' => ['required', 'string']])['password'];
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => ['Your password is not correct.']]);
        }
    }

    private function notify(User $user, string $template): void
    {
        EmailTemplates::send($template, (string) $user->email, [
            'name' => $user->name,
            'changed_at' => now($user->timezone ?? 'UTC')->format('j M Y, H:i T'),
        ]);
    }
}
