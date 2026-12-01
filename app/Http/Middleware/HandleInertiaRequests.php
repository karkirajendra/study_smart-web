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
            'impersonating' => fn () => $request->session()->get(\App\Http\Controllers\StudySmart\Web\ImpersonationController::SESSION_KEY),
            'site' => SiteSetting::values(),
            'menus' => fn () => [
                'header' => \App\Models\StudySmart\CmsRecord::query()->ofType('menu_item')->where('is_published', true)
                    ->where('data->menu', 'header')->orderBy('position')->orderBy('id')->get(['title', 'url'])->map(fn ($m) => ['title' => $m->title, 'url' => $m->url])->values()->all(),
                'footer' => \App\Models\StudySmart\CmsRecord::query()->ofType('menu_item')->where('is_published', true)
                    ->where('data->menu', 'footer')->orderBy('position')->orderBy('id')->get(['title', 'url'])->map(fn ($m) => ['title' => $m->title, 'url' => $m->url])->values()->all(),
            ],
            'sections' => fn () => collect(\App\Services\StudySmart\Cms\CmsSchema::types())
                ->filter(fn (array $t) => ! empty($t['public']))
                ->map(fn (array $t) => ['label' => $t['label'], 'path' => $t['public']['path']])
                ->values()->all(),
            'notifications_unread' => $user ? AppNotification::query()->where('user_id', $user->id)->unread()->count() : 0,
        ];
    }
}
