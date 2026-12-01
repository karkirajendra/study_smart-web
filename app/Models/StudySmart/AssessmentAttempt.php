<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssessmentAttempt extends Model
{
    protected $table = 'ss_assessment_attempts';

    protected $fillable = [
        'user_id',
        'topic_id',
        'submission_uuid',
        'scored_questions',
        'correct_answers',
        'score',
        'is_valid',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'float',
            'is_valid' => 'boolean',
            'submitted_at' => 'datetime',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class, 'attempt_id');
    }
}
