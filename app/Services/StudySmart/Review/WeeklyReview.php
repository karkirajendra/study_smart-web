<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Review;

use App\Models\StudySmart\StudyPlanItem;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Compares what the plans predicted for the last seven days with what the student actually did.
 * The accuracy figure is shown as it is; it is not adjusted to look better.
 */
final class WeeklyReview
{
    /** @return array<string, mixed> */
    public function forUser(User $user, CarbonImmutable $today): array
    {
        $start = $today->subDays(6);
        $items = StudyPlanItem::query()
            ->join('ss_study_plans', 'ss_study_plans.id', '=', 'ss_study_plan_items.study_plan_id')
            ->where('ss_study_plan_items.user_id', $user->id)
            ->whereBetween('ss_study_plans.plan_date', [$start->toDateString(), $today->toDateString()])
            ->get(['ss_study_plans.plan_date as plan_date', 'ss_study_plan_items.planned_minutes', 'ss_study_plan_items.actual_minutes',
                'ss_study_plan_items.status', 'ss_study_plan_items.item_type']);

        $planned = (int) $items->sum('planned_minutes');
        $done = (int) $items->where('status', 'completed')->sum(fn ($i) => (int) ($i->actual_minutes ?? $i->planned_minutes));
        $days = [];
        for ($d = 0; $d < 7; $d++) {
            $date = $start->addDays($d)->toDateString();
            $day = $items->where('plan_date', $date);
            $days[] = [
                'date' => $date,
                'planned' => (int) $day->sum('planned_minutes'),
                'done' => (int) $day->where('status', 'completed')->sum(fn ($i) => (int) ($i->actual_minutes ?? $i->planned_minutes)),
            ];
        }

        $counts = $items->countBy('status')->all();

        return [
            'from' => $start->toDateString(),
            'to' => $today->toDateString(),
            'planned_minutes' => $planned,
            'done_minutes' => $done,
            // How much of the predicted work was done. Above 100% means more was done than planned.
            'accuracy_percent' => $planned === 0 ? null : round(100 * $done / $planned, 1),
            'completed' => (int) ($counts['completed'] ?? 0),
            'skipped' => (int) ($counts['skipped'] ?? 0),
            'deferred' => (int) ($counts['deferred'] ?? 0),
            'pending' => (int) ($counts['pending'] ?? 0),
            'days' => $days,
            'by_type' => $items->groupBy('item_type')->map(fn ($g) => [
                'planned' => (int) $g->sum('planned_minutes'),
                'done' => (int) $g->where('status', 'completed')->sum(fn ($i) => (int) ($i->actual_minutes ?? $i->planned_minutes)),
            ])->all(),
            'advice' => $this->advice($planned, $done, (int) ($counts['skipped'] ?? 0)),
        ];
    }

    private function advice(int $planned, int $done, int $skipped): string
    {
        if ($planned === 0) {
            return 'No plan items in the last week yet. Generate a plan to start tracking.';
        }
        $ratio = $done / $planned;

        return match (true) {
            $ratio >= 0.9 => 'Strong week. Consider raising your weekly target a little if it feels easy.',
            $ratio >= 0.6 => 'Good progress. Shorter sessions on the skipped days may help you keep the rhythm.',
            $skipped > 0 => 'Many items were skipped. Consider lowering your weekly target or moving sessions to times you are free.',
            default => 'Less than 60% of the plan was done. Check your availability and the weekly target in your profile.',
        };
    }
}
