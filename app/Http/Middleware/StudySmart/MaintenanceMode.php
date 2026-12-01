<?php

declare(strict_types=1);

namespace App\Http\Middleware\StudySmart;

use App\Models\StudySmart\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When "maintenance mode" is on (Site settings > General), visitors and students see the maintenance notice.
 * Staff can keep working, and the staff sign-in page stays open so they can get in.
 */
class MaintenanceMode
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SiteSetting::get('site.maintenance_mode', '0') !== '1' || $this->allowed($request)) {
            return $next($request);
        }

        return response()->view('errors.503', [
            'message' => SiteSetting::get('site.maintenance_message', 'We will be back shortly.'),
        ], 503)->header('Retry-After', '3600');
    }

    private function allowed(Request $request): bool
    {
        if ($request->is('api/*') || $request->is('studysmart/login') || $request->is('studysmart/two-factor')) {
            return true;
        }

        return $request->user()?->canManageStudySmartContent() === true;
    }
}
