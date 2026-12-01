<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TopicMastery extends Model
{
    protected $table = 'ss_topic_masteries';

    protected $fillable = [
        'user_id',
        'topic_id',
        'mastery',
        'evidence_count',
        'last_attempt_id',
        'estimator_version',
    ];

    protected function casts(): array
    {
        return [
            'mastery' => 'float',
            'evidence_count' => 'integer',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
