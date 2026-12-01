<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Flashcard extends Model
{
    protected $table = 'ss_flashcards';

    protected $fillable = [
        'topic_id',
        'prompt',
        'answer',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
