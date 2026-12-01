<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;

class FlashcardReview extends Model
{
    protected $table = 'ss_flashcard_reviews';

    protected $fillable = [
        'user_id',
        'flashcard_id',
        'review_uuid',
        'quality',
        'prior_state',
        'new_state',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'prior_state' => 'array',
            'new_state' => 'array',
            'reviewed_at' => 'datetime',
            'quality' => 'integer',
        ];
    }
}
