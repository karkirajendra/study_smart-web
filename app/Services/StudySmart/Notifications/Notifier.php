<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Notifications;

use App\Models\StudySmart\AppNotification;
use App\Models\User;

/**
 * Creates in-app notifications. A dedupe key makes the call idempotent: the same event is stored once.
 */
final class Notifier
{
    /** @param  array<string, mixed>  $data */
    public static function notify(User $user, string $type, string $title, ?string $body = null, array $data = [], ?string $dedupeKey = null): ?AppNotification
    {
        if ($dedupeKey !== null) {
            $exists = AppNotification::query()->where('user_id', $user->id)->where('dedupe_key', $dedupeKey)->exists();
            if ($exists) {
                return null;
            }
        }

        return AppNotification::query()->create([
            'user_id' => $user->id,
            'type' => $type,
            'title' => $title,
            'body' => $body,
            'data' => $data ?: null,
            'dedupe_key' => $dedupeKey,
        ]);
    }
}
