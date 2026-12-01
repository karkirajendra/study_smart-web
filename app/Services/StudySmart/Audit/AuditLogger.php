<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Audit;

use App\Models\StudySmart\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

/**
 * Records administrative changes. Changes are stored as {field: [before, after]}, with secrets never included.
 */
final class AuditLogger
{
    /** Fields that must never appear in an audit trail. */
    private const REDACTED = ['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'];

    /**
     * @param  array<string, mixed>  $changes
     */
    public static function record(?User $actor, string $action, ?Model $subject = null, array $changes = []): AuditLog
    {
        $clean = [];
        foreach ($changes as $field => $pair) {
            if (in_array($field, self::REDACTED, true)) {
                $clean[$field] = ['[redacted]', '[redacted]'];

                continue;
            }
            $clean[$field] = $pair;
        }

        return AuditLog::query()->create([
            'actor_id' => $actor?->id,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_key' => $subject ? (string) $subject->getKey() : null,
            'changes' => $clean ?: null,
            'ip' => Request::ip(),
            'user_agent' => mb_substr((string) Request::userAgent(), 0, 255),
            'created_at' => now(),
        ]);
    }
}
