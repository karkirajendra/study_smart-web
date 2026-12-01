<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\StudySmart\AppNotification;
use App\Models\StudySmart\SiteSetting;
use Illuminate\Http\Request;
use Inertia\Middleware;

/**
 * Inertia root and shared props for the StudySmart portal.
 */
class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'studysmart';

    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'auth' => ['user' => $user ? [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'timezone' => $user->timezone,
                'can_manage_content' => $user->canManageStudySmartContent(),
            ] : null],
            'flash' => ['status' => session('status')],
            'site' => SiteSetting::values(),
            'notifications_unread' => $user ? AppNotification::query()->where('user_id', $user->id)->unread()->count() : 0,
        ];
    }
}
