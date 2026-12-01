<?php

declare(strict_types=1);

namespace App\Models\StudySmart;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudyPlan extends Model
{
    protected $table = 'ss_study_plans';

    protected $fillable = [
        'user_id',
        'plan_date',
        'algorithm_config_version',
        'capacity_minutes',
        'planned_minutes',
        'inputs',
        'warnings',
    ];

    protected function casts(): array
    {
        return [
            'plan_date' => 'date:Y-m-d',
            'inputs' => 'array',
            'warnings' => 'array',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(StudyPlanItem::class);
    }
}
