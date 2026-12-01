<?php

declare(strict_types=1);

namespace App\Http\Middleware\StudySmart;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Route guard: `studysmart.can:studysmart.users.manage` lets only roles holding that permission through. */
class RequirePermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (! $request->user()?->hasPermission($permission)) {
            return response()->json(['message' => 'Your role does not allow this action.'], 403);
        }

        return $next($request);
    }
}
