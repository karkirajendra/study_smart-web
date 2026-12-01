<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Review;

use App\Models\StudySmart\StudyPlanItem;
use App\Models\User;
use App\Services\StudySmart\StudyPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Missed work from the last seven days is marked deferred (kept for the record) and today's plan is rebuilt.
 * The planner then fits what it can into today's time, so the backlog never grows past what the day allows.
 */
final class CatchUp
{
    public function __construct(private readonly StudyPlanService $plans)
    {
    }

    /** @return array{count: int, minutes: int} */
    public function missed(User $user, CarbonImmutable $today): array
    {
        $items = $this->query($user, $today)->get(['ss_study_plan_items.planned_minutes']);

        return ['count' => $items->count(), 'minutes' => (int) $items->sum('planned_minutes')];
    }

    /** @return array{deferred: int, today_items: int} */
    public function apply(User $user, CarbonImmutable $today): array
    {
        $ids = $this->query($user, $today)->pluck('ss_study_plan_items.id')->all();

        DB::transaction(function () use ($ids) {
            StudyPlanItem::query()->whereIn('id', $ids)->update(['status' => 'deferred']);
        });

        $plan = $this->plans->generate($user, $today->toDateString());

        return ['deferred' => count($ids), 'today_items' => $plan->items->count()];
    }

    private function query(User $user, CarbonImmutable $today)
    {
        return StudyPlanItem::query()
            ->join('ss_study_plans', 'ss_study_plans.id', '=', 'ss_study_plan_items.study_plan_id')
            ->where('ss_study_plan_items.user_id', $user->id)
            ->where('ss_study_plan_items.status', 'pending')
            ->whereBetween('ss_study_plans.plan_date', [$today->subDays(7)->toDateString(), $today->subDay()->toDateString()]);
    }
}
