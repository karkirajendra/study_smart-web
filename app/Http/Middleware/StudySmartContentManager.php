<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Allows only content managers and administrators to reach StudySmart's admin endpoints (spec FR-12).
 */
class StudySmartContentManager
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->canManageStudySmartContent()) {
            return response()->json(['message' => 'You are not allowed to manage StudySmart content.'], 403);
        }

        return $next($request);
    }
}
