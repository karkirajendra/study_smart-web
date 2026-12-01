<?php

declare(strict_types=1);

namespace App\Http\Middleware\StudySmart;

use Illuminate\Auth\Middleware\Authenticate as BaseAuthenticate;
use Illuminate\Http\Request;

/** Sends unauthenticated StudySmart web requests to the StudySmart login, */
class Authenticate extends BaseAuthenticate
{
    protected function redirectTo(Request $request): ?string
    {
        return $request->expectsJson() ? null : route('studysmart.login');
    }
}
