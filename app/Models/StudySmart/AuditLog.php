<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Append-only: the application only inserts rows here. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $table = 'ss_audit_logs';

    protected $fillable = ['actor_id', 'action', 'subject_type', 'subject_key', 'changes', 'ip', 'user_agent', 'created_at'];

    protected function casts(): array
    {
        return ['changes' => 'array', 'created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
