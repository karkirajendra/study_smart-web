<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AuditLog;
use App\Models\StudySmart\Permission;
use App\Models\StudySmart\Role;
use App\Models\User;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Auth\LoginThrottle;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Http\Controllers\StudySmart\Web\ImpersonationController;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Staff accounts, roles, account unlocks and the audit log. Every route is behind a permission guard.
 */
class StudySmartStaffAdminController extends Controller
{
    /** Roles that can be assigned to staff from the admin (students are created by signing up). */
    private const STAFF_ROLES = ['content_manager', 'admin'];

    public function users(Request $request): JsonResponse
    {
        $data = $request->validate([
            'role' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $users = User::query()
            ->when($data['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($data['q'] ?? null, fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->orderBy('name')
            ->paginate(25, ['id', 'name', 'email', 'role', 'email_verified_at', 'two_factor_confirmed_at', 'last_login_at', 'created_at']);

        return response()->json($users);
    }

    /** Creates a staff account and emails an invitation with a one-time link to choose a password. */
    public function invite(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', 'in:'.implode(',', self::STAFF_ROLES)],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Str::random(40), // unusable until the invitee sets their own password
            'role' => $data['role'],
            'timezone' => 'UTC',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        $token = Password::broker('users')->createToken($user);
        $url = route('studysmart.password.reset', ['token' => $token, 'email' => $user->email]);
        EmailTemplates::send('auth.staff_invited', (string) $user->email, [
            'name' => $user->name,
            'role' => $this->roleName($data['role']),
            'url' => $url,
        ], $user->id);

        AuditLogger::record($request->user(), 'user.invited', $user, ['role' => [null, $data['role']], 'email' => [null, $user->email]]);

        return response()->json(['data' => $user->only(['id', 'name', 'email', 'role'])], 201);
    }

    public function changeRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role' => ['required', 'string', Rule::exists('ss_roles', 'key')]]);
        $from = $user->role;
        if ($from === $data['role']) {
            return response()->json(['data' => $user->only(['id', 'role'])]);
        }
        if ($user->id === $request->user()->id && $data['role'] !== 'admin') {
            throw ValidationException::withMessages(['role' => ['You cannot remove your own administrator role.']]);
        }
        if ($from === 'admin' && $this->adminCount() <= 1) {
            throw ValidationException::withMessages(['role' => ['At least one administrator must remain.']]);
        }

        $user->forceFill(['role' => $data['role']])->save();
        AuditLogger::record($request->user(), 'user.role_changed', $user, ['role' => [$from, $data['role']]]);

        return response()->json(['data' => $user->only(['id', 'role'])]);
    }

    /** Clears the failed-sign-in lock on an account (for a student who is locked out). */
    public function unlock(Request $request, User $user): JsonResponse
    {
        $wasLocked = RateLimiter::tooManyAttempts(LoginThrottle::key((string) $user->email), LoginThrottle::MAX_ATTEMPTS);
        LoginThrottle::clear((string) $user->email);
        AuditLogger::record($request->user(), 'user.unlocked', $user, ['was_locked' => [$wasLocked, false]]);

        return response()->json(['data' => ['unlocked' => true, 'was_locked' => $wasLocked]]);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::query()->with('permissions:id,key,description')->orderBy('id')->get()->map(fn (Role $r) => [
            'key' => $r->key,
            'name' => $r->name,
            'permissions' => $r->permissions->map(fn (Permission $p) => ['key' => $p->key, 'description' => $p->description])->values(),
        ]);

        return response()->json(['data' => $roles]);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'subject' => ['nullable', 'string', 'max:120'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $rows = AuditLog::query()->with('actor:id,name,email')
            ->when($data['action'] ?? null, fn ($q, $a) => $q->where('action', 'like', $a.'%'))
            ->when($data['subject'] ?? null, fn ($q, $s) => $q->where('subject_type', $s))
            ->when($data['from'] ?? null, fn ($q, $f) => $q->whereDate('created_at', '>=', $f))
            ->when($data['to'] ?? null, fn ($q, $t) => $q->whereDate('created_at', '<=', $t))
            ->orderByDesc('id')->paginate(min(100, max(5, (int) $request->integer('per_page', 10))));

        return response()->json($rows);
    }

    private function adminCount(): int
    {
        return User::query()->where('role', 'admin')->count();
    }

    private function roleName(string $key): string
    {
        return (string) Role::query()->where('key', $key)->value('name');
    }

    /**
     * A short signed link that opens the student app signed in as this student (support sign-in). Only student
     * accounts can be opened this way. Every link is audited.
     */
    public function signInLink(Request $request, User $user): JsonResponse
    {
        abort_unless($user->role === User::ROLE_STUDENT, 422, 'Only student accounts can be opened this way.');

        $url = URL::temporarySignedRoute('studysmart.impersonate', now()->addMinutes(ImpersonationController::LINK_MINUTES), [
            'user' => $user->id,
            'by' => $request->user()->id,
            'nonce' => ImpersonationController::newNonce(),
        ]);
        AuditLogger::record($request->user(), 'impersonation.link_created', $user, ['student' => [null, $user->email]]);

        return response()->json(['url' => $url, 'expires_in_minutes' => ImpersonationController::LINK_MINUTES]);
    }
}
