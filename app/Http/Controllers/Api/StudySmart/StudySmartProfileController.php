<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AuditLog;
use App\Models\User;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Auth\TwoFactorService;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Support\StudySmart\PasswordRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * The signed-in user's own profile: details, password, two-factor sign-in, devices (API tokens) and activity.
 * Available to every signed-in StudySmart user, staff or student.
 */
class StudySmartProfileController extends Controller
{
    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function show(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'user' => $this->profile($user),
            'mfa' => $this->mfaStatus($user),
            'devices' => $this->devices($user, $request),
            'activity' => $this->activity($user),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $before = ['name' => $user->name, 'email' => $user->email];
        $emailChanged = $data['email'] !== $user->email;
        $user->forceFill($data);
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->save();
        if ($emailChanged) {
            // Sign-in needs a verified address, so the new one gets a verification link straight away.
            $user->sendEmailVerificationNotification();
        }

        $changes = [];
        foreach ($before as $field => $old) {
            if ($old !== $user->{$field}) {
                $changes[$field] = [$old, $user->{$field}];
            }
        }
        AuditLogger::record($user, 'profile.updated', $user, $changes);

        return response()->json(['user' => $this->profile($user->refresh()), 'message' => 'Profile saved.']);
    }

    public function changePassword(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => PasswordRules::new(),
        ]);

        $user->forceFill(['password' => $data['password']])->save();
        // A new password signs out every other device: revoke all tokens except the one in use.
        $current = $user->currentAccessToken();
        $user->tokens()->when($current, fn ($q) => $q->where('id', '!=', $current->id))->delete();
        AuditLogger::record($user, 'password.changed', $user, ['password' => ['[redacted]', '[redacted]']]);
        EmailTemplates::send('auth.password_changed', (string) $user->email, ['name' => $user->name]);

        return response()->json(['message' => 'Your password has been changed. Other devices were signed out.']);
    }

    /** @return list<array<string, mixed>> */
    private function devices(User $user, Request $request): array
    {
        $current = $request->user()?->currentAccessToken();

        return $user->tokens()->orderByDesc('last_used_at')->orderByDesc('created_at')->get()
            ->map(fn (PersonalAccessToken $token) => [
                'id' => $token->id,
                'name' => $token->name,
                'last_used_at' => optional($token->last_used_at)->toIso8601String(),
                'created_at' => optional($token->created_at)->toIso8601String(),
                'current' => $current !== null && (int) $current->id === (int) $token->id,
            ])->values()->all();
    }

    public function revokeDevice(Request $request, int $token): JsonResponse
    {
        $deleted = $request->user()->tokens()->whereKey($token)->delete();
        abort_if($deleted === 0, 404, 'That device is not signed in to this account.');
        AuditLogger::record($request->user(), 'device.revoked', $request->user(), []);

        return response()->json(['message' => 'That device has been signed out.']);
    }

    public function mfa(Request $request): JsonResponse
    {
        return response()->json(['mfa' => $this->mfaStatus($request->user())]);
    }

    public function mfaBegin(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages(['mfa' => ['Two-factor sign-in is already on.']]);
        }

        return response()->json(['setup' => $this->twoFactor->begin($user)]);
    }

    public function mfaConfirm(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();
        $codes = $this->twoFactor->confirm($user, $data['code']);
        AuditLogger::record($user, 'mfa.enabled', $user, ['two_factor' => [false, true]]);
        EmailTemplates::send('auth.mfa_enabled', (string) $user->email, ['name' => $user->name]);

        return response()->json(['recovery_codes' => $codes, 'mfa' => $this->mfaStatus($user->refresh())]);
    }

    public function mfaRecoveryCodes(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        $this->assertPassword($user, $data['password']);
        abort_unless($user->hasTwoFactorEnabled(), 422, 'Turn on two-factor sign-in first.');

        $codes = $this->twoFactor->regenerateRecoveryCodes($user);
        AuditLogger::record($user, 'mfa.recovery_codes_regenerated', $user, []);

        return response()->json(['recovery_codes' => $codes]);
    }

    public function mfaDisable(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $user = $request->user();
        $this->assertPassword($user, $data['password']);

        $this->twoFactor->disable($user);
        AuditLogger::record($user, 'mfa.disabled', $user, ['two_factor' => [true, false]]);
        EmailTemplates::send('auth.mfa_disabled', (string) $user->email, ['name' => $user->name]);

        return response()->json(['message' => 'Two-factor sign-in is off.', 'mfa' => $this->mfaStatus($user->refresh())]);
    }

    /** @return array<string, mixed> */
    private function profile(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'email_verified' => $user->email_verified_at !== null,
            'can_manage_content' => $user->canManageStudySmartContent(),
            'permissions' => $user->permissionKeys(),
        ];
    }

    /** @return array{enabled: bool} */
    private function mfaStatus(User $user): array
    {
        return ['enabled' => $user->hasTwoFactorEnabled()];
    }

    /** @return list<array<string, mixed>> */
    private function activity(User $user): array
    {
        return AuditLog::query()->where('actor_id', $user->id)->orderByDesc('id')->limit(30)->get()
            ->map(fn (AuditLog $log) => [
                'id' => $log->id,
                'action' => $log->action,
                'subject_type' => $log->subject_type,
                'ip' => $log->ip,
                'created_at' => optional($log->created_at)->toIso8601String(),
            ])->values()->all();
    }

    private function assertPassword(User $user, string $password): void
    {
        if (! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages(['password' => ['Your password is not correct.']]);
        }
    }
}
