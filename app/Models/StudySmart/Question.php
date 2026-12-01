<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $table = 'ss_questions';

    protected $fillable = [
        'topic_id',
        'question',
        'options',
        'correct_option',
        'version',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'is_published' => 'boolean',
            'version' => 'integer',
            'correct_option' => 'integer',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }

    public function attemptAnswers(): HasMany
    {
        return $this->hasMany(AttemptAnswer::class, 'question_id');
    }
}
