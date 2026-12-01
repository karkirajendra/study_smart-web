<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AppNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The student's notification feed: reminders, deadlines, plan changes and review backlog. */
class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tz = $user->timezone ?? 'UTC';
        $unreadOnly = $request->boolean('unread');

        $query = AppNotification::query()->where('user_id', $user->id);
        if ($unreadOnly) {
            $query->whereNull('read_at');
        }

        $notifications = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(30)
            ->through(function (AppNotification $n) use ($tz) {
                $at = $n->created_at?->timezone($tz);
                $day = $at === null ? 'earlier' : match (true) {
                    $at->isToday() => 'today',
                    $at->isYesterday() => 'yesterday',
                    $at->isCurrentWeek() => 'this_week',
                    default => 'earlier',
                };

                return [
                    'id' => $n->id,
                    'type' => $n->type,
                    'title' => $n->title,
                    'body' => $n->body,
                    'read' => $n->read_at !== null,
                    'day' => $day,
                    'day_label' => $at?->format('j M Y'),
                    'time' => $at?->format('H:i'),
                ];
            });

        $counts = [
            'unread' => AppNotification::query()->where('user_id', $user->id)->whereNull('read_at')->count(),
            'total' => AppNotification::query()->where('user_id', $user->id)->count(),
        ];

        return Inertia::render('Notifications', ['notifications' => $notifications, 'counts' => $counts, 'unreadOnly' => $unreadOnly]);
    }

    public function markRead(Request $request, AppNotification $notification): RedirectResponse
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $notification->forceFill(['read_at' => $notification->read_at ?? now()])->save();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        AppNotification::query()->where('user_id', $request->user()->id)->unread()->update(['read_at' => now()]);

        return back();
    }
}
