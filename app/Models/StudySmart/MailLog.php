<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailLog extends Model
{
    public const QUEUED = 'queued';

    public const SENT = 'sent';

    public const FAILED = 'failed';

    protected $table = 'ss_mail_logs';

    protected $fillable = ['user_id', 'template_key', 'recipient', 'subject', 'status', 'attempts', 'error', 'sent_at'];

    protected function casts(): array
    {
        return ['attempts' => 'integer', 'sent_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
