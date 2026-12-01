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
        $notifications = AppNotification::query()->where('user_id', $request->user()->id)
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(30)
            ->through(fn (AppNotification $n) => [
                'id' => $n->id,
                'type' => $n->type,
                'title' => $n->title,
                'body' => $n->body,
                'read' => $n->read_at !== null,
                'created_at' => $n->created_at?->timezone($request->user()->timezone ?? 'UTC')->format('j M, H:i'),
            ]);

        return Inertia::render('Notifications', ['notifications' => $notifications]);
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
