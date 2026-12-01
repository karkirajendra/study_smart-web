<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FlashcardState extends Model
{
    protected $table = 'ss_flashcard_states';

    protected $fillable = [
        'user_id',
        'flashcard_id',
        'ease_factor',
        'repetitions',
        'interval_days',
        'next_review_date',
    ];

    protected function casts(): array
    {
        return [
            'ease_factor' => 'float',
            'repetitions' => 'integer',
            'interval_days' => 'integer',
            'next_review_date' => 'date:Y-m-d',
        ];
    }

    public function flashcard(): BelongsTo
    {
        return $this->belongsTo(Flashcard::class);
    }
}
