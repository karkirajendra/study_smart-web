<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicTask extends Model
{
    protected $table = 'ss_academic_tasks';

    protected $fillable = [
        'user_id',
        'subject_id',
        'topic_id',
        'title',
        'kind',
        'deadline',
        'exam_date',
        'remaining_minutes',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'deadline' => 'date:Y-m-d',
            'exam_date' => 'date:Y-m-d',
            'remaining_minutes' => 'integer',
        ];
    }

    public function topic(): BelongsTo
    {
        return $this->belongsTo(Topic::class);
    }
}
