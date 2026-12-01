<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudyPlanItem extends Model
{
    protected $table = 'ss_study_plan_items';

    protected $fillable = [
        'study_plan_id',
        'user_id',
        'item_type',
        'ref_id',
        'title',
        'start_minute',
        'end_minute',
        'planned_minutes',
        'actual_minutes',
        'priority',
        'reason',
        'explanation',
        'completed_at',
        'status',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(StudyPlan::class, 'study_plan_id');
    }

    protected function casts(): array
    {
        return ['explanation' => 'array', 'completed_at' => 'datetime'];
    }
}
