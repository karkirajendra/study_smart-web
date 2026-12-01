<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the student is signed in. Sessions are identified to the browser by a hash, never by the cookie value.
 */
class SessionController extends Controller
{
    public function index(Request $request): Response
    {
        $currentId = $request->session()->getId();
        $sessions = DB::table('sessions')->where('user_id', $request->user()->id)
            ->orderByDesc('last_activity')->get()
            ->map(fn ($row) => [
                'key' => sha1((string) $row->id),
                'device' => self::device((string) $row->user_agent),
                'ip' => $row->ip_address,
                'last_active' => now()->setTimestamp((int) $row->last_activity)->diffForHumans(),
                'current' => hash_equals((string) $row->id, $currentId),
            ])->values();

        return Inertia::render('SecuritySessions', ['sessions' => $sessions]);
    }

    public function revoke(Request $request, string $key): RedirectResponse
    {
        $deleted = DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())
            ->get(['id'])
            ->filter(fn ($row) => hash_equals($key, sha1((string) $row->id)))
            ->each(fn ($row) => DB::table('sessions')->where('id', $row->id)->delete());

        abort_if($deleted->isEmpty(), 404);

        return back()->with('status', 'That device has been signed out.');
    }

    public function revokeOthers(Request $request): RedirectResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        if (! Hash::check($data['password'], $request->user()->password)) {
            throw ValidationException::withMessages(['password' => ['Your password is not correct.']]);
        }

        DB::table('sessions')->where('user_id', $request->user()->id)
            ->where('id', '!=', $request->session()->getId())->delete();

        return back()->with('status', 'All other devices have been signed out.');
    }

    /** A short, human label such as "Chrome on Windows" from a user-agent string. */
    public static function device(string $agent): string
    {
        $browser = match (true) {
            str_contains($agent, 'Edg') => 'Edge',
            str_contains($agent, 'Firefox') => 'Firefox',
            str_contains($agent, 'Chrome') => 'Chrome',
            str_contains($agent, 'Safari') => 'Safari',
            default => 'Browser',
        };
        $os = match (true) {
            str_contains($agent, 'Android') => 'Android',
            str_contains($agent, 'iPhone'), str_contains($agent, 'iPad') => 'iOS',
            str_contains($agent, 'Windows') => 'Windows',
            str_contains($agent, 'Mac OS') => 'macOS',
            str_contains($agent, 'Linux') => 'Linux',
            default => 'unknown device',
        };

        return "{$browser} on {$os}";
    }
}
