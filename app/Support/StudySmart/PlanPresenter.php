<?php

declare(strict_types=1);

namespace App\Support\StudySmart;

use App\Models\StudySmart\StudyPlan;

/** Shapes a study plan for the student web pages and the API (one definition, no drift). */
final class PlanPresenter
{
    /** @return array<string, mixed> */
    public static function present(StudyPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'plan_date' => $plan->plan_date->format('Y-m-d'),
            'algorithm_config_version' => $plan->algorithm_config_version,
            'capacity_minutes' => $plan->capacity_minutes,
            'planned_minutes' => $plan->planned_minutes,
            'warnings' => $plan->warnings ?? [],
            'deferred' => $plan->inputs['deferred'] ?? [],
            'items' => $plan->items->sortBy('start_minute')->values()->map(fn ($item) => [
                'id' => $item->id,
                'item_type' => $item->item_type,
                'title' => $item->title,
                'start_minute' => $item->start_minute,
                'end_minute' => $item->end_minute,
                'planned_minutes' => $item->planned_minutes,
                'actual_minutes' => $item->actual_minutes,
                'priority' => $item->priority,
                'reason' => $item->reason,
                'explanation' => $item->explanation,
                'status' => $item->status,
            ])->all(),
        ];
    }

    /** Minutes of day to "HH:MM". */
    public static function clock(int $minutes): string
    {
        return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
    }
}
