<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Services\StudySmart\Audit\AuditLogger;
use App\Services\StudySmart\Auth\DataExportService;
use App\Services\StudySmart\Mail\EmailTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/** Data download and account deletion (student's own data, always behind the password). */
class AccountController extends Controller
{
    public function export(Request $request, DataExportService $exporter): JsonResponse
    {
        $name = 'studysmart-data-'.now()->format('Ymd-His').'.json';

        return response()->json($exporter->forUser($request->user()), 200, [
            'Content-Disposition' => 'attachment; filename="'.$name.'"',
        ], JSON_PRETTY_PRINT);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string'],
            'confirm' => ['required', 'in:DELETE'],
        ]);
        $user = $request->user();
        if (! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['password' => ['Your password is not correct.']]);
        }

        EmailTemplates::send('auth.account_deleted', (string) $user->email, ['name' => $user->name]);
        AuditLogger::record($user, 'account.deleted', null, ['email' => [$user->email, null]]);

        DB::table('sessions')->where('user_id', $user->id)->delete();
        Auth::guard('web')->logout();
        $user->delete(); // cascades to the student's StudySmart rows; audit and mail rows keep an empty actor

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('studysmart.login')->with('status', 'Your account and study data have been deleted.');
    }
}
