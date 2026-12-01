<?php

declare(strict_types=1);

namespace App\Http\Middleware\StudySmart;

use App\Http\Controllers\StudySmart\Web\ImpersonationController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuses changes to the account (profile, password, two-factor, deletion) while an administrator is viewing it. */
class NotWhileImpersonating
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->session()->has(ImpersonationController::SESSION_KEY)) {
            abort(403, 'Account changes are not allowed while you are viewing this account as support.');
        }

        return $next($request);
    }
}
