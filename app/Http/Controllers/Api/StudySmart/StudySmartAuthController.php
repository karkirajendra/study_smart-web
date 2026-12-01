<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Auth\LoginThrottle;
use App\Services\StudySmart\Auth\TwoFactorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Token sign-in for the StudySmart student app and the admin SPA (Sanctum personal access tokens).
 * Applies the same rules as the web sign-in: lockout after repeated failures, verified email, and a two-factor
 * challenge when two-factor sign-in is on.
 */
class StudySmartAuthController extends Controller
{
    private const CHALLENGE_SECONDS = 300;

    private const CHALLENGE_ATTEMPTS = 5;

    public function __construct(private readonly TwoFactorService $twoFactor)
    {
    }

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        LoginThrottle::assertNotLocked($data['email']);

        $user = User::query()->where('email', $data['email'])->first();
        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            LoginThrottle::failed($data['email'], $user?->name);
            throw ValidationException::withMessages(['email' => ['These credentials do not match our records.']]);
        }
        LoginThrottle::clear($data['email']);

        if (! $user->hasVerifiedEmail()) {
            throw ValidationException::withMessages(['email' => ['Please verify your email address first. Check your inbox, or request a new link.']]);
        }

        if ($user->hasTwoFactorEnabled()) {
            $challenge = Str::random(40);
            Cache::put($this->challengeKey($challenge), ['user' => $user->id, 'attempts' => 0], self::CHALLENGE_SECONDS);

            return response()->json(['two_factor' => true, 'challenge' => $challenge]);
        }

        return $this->issueToken($user);
    }

    /** Second step after a two-factor sign-in: a code from the app, or one recovery code. */
    public function twoFactor(Request $request): JsonResponse
    {
        $data = $request->validate([
            'challenge' => ['required', 'string', 'size:40'],
            'code' => ['required_without:recovery_code', 'nullable', 'string', 'max:10'],
            'recovery_code' => ['required_without:code', 'nullable', 'string', 'max:20'],
        ]);

        $key = $this->challengeKey($data['challenge']);
        $state = Cache::get($key);
        if ($state === null) {
            throw ValidationException::withMessages(['code' => ['This sign-in has expired. Enter your email and password again.']]);
        }

        $user = User::query()->find($state['user']);
        $valid = $user !== null && (isset($data['recovery_code'])
            ? $this->twoFactor->consumeRecoveryCode($user, $data['recovery_code'])
            : $this->twoFactor->verifyCode($user, $data['code']));

        if (! $valid) {
            $state['attempts']++;
            if ($state['attempts'] >= self::CHALLENGE_ATTEMPTS) {
                Cache::forget($key);
                throw ValidationException::withMessages(['code' => ['Too many attempts. Sign in again.']]);
            }
            Cache::put($key, $state, self::CHALLENGE_SECONDS);
            throw ValidationException::withMessages(['code' => ['That code is not correct. Check your authenticator app and try again.']]);
        }

        Cache::forget($key);

        return $this->issueToken($user);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => $this->payload($request->user())]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    private function issueToken(User $user): JsonResponse
    {
        AuditLogger::record($user, 'auth.signed_in', $user, []);

        return response()->json([
            'token' => $user->createToken('studysmart')->plainTextToken,
            'user' => $this->payload($user),
        ]);
    }

    private function challengeKey(string $challenge): string
    {
        return 'studysmart:api-mfa:'.hash('sha256', $challenge);
    }

    /** @return array<string, mixed> */
    private function payload(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'can_manage_content' => $user->canManageStudySmartContent(),
            'permissions' => $user->permissionKeys(),
            'mfa_enabled' => $user->hasTwoFactorEnabled(),
        ];
    }
}
