<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\StudySmart\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * "Log in as a student" for support. An administrator asks the admin app for a short signed link; opening it in the
 * browser signs the browser in as that student. The session is marked, a banner shows on every page, the link can be
 * used once, and every start and stop is written to the audit log.
 */
class ImpersonationController extends Controller
{
    public const SESSION_KEY = 'studysmart_impersonator';

    public const LINK_MINUTES = 2;

    /** The signed link. Only the admin app can create it, and only for student accounts. */
    public function start(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->hasValidSignature(), 403, 'This link has expired or is not valid.');
        abort_unless($user->role === User::ROLE_STUDENT, 403, 'Only student accounts can be opened this way.');

        $nonce = (string) $request->query('nonce', '');
        $key = 'studysmart:impersonate:'.hash('sha256', $nonce);
        abort_if($nonce === '' || ! Cache::add($key, true, now()->addMinutes(self::LINK_MINUTES + 5)), 403, 'This link has already been used.');

        $admin = User::query()->find((int) $request->query('by'));
        abort_if($admin === null || ! $admin->canManageStudySmartContent(), 403);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(self::SESSION_KEY, ['by' => $admin->name, 'by_id' => $admin->id, 'student' => $user->name]);

        AuditLogger::record($admin, 'impersonation.started', $user, ['student' => [null, $user->email]]);

        return redirect()->route('studysmart.dashboard');
    }

    /** Ends the impersonated session and returns to the admin app. */
    public function stop(Request $request): RedirectResponse
    {
        $info = $request->session()->pull(self::SESSION_KEY);
        $student = Auth::guard('web')->user();
        if ($info !== null && $student !== null) {
            AuditLogger::record(User::query()->find($info['by_id'] ?? null), 'impersonation.stopped', $student, []);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(config('studysmart.admin_url'));
    }

    /** A fresh nonce for each link, so a copied link cannot be reused after it has been opened once. */
    public static function newNonce(): string
    {
        return Str::random(32);
    }
}
