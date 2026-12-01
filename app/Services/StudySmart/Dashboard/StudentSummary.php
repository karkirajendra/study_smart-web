<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Dashboard;

use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\TopicMastery;
use App\Models\User;
use App\Services\StudySmart\StudyPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * The numbers on the student's home screen: this week's study time, the streak, progress by subject, and the
 * next deadline. Everything is computed from the student's own records.
 */
final class StudentSummary
{
    public function __construct(private readonly StudyPlanService $plans)
    {
    }

    /** @return array<string, mixed> */
    public function for(User $user, CarbonImmutable $today): array
    {
        $completedDays = $this->completedDays($user, $today->subDays(60), $today);

        return [
            'week_minutes' => $this->weekMinutes($user, $today),
            'streak_days' => $this->streak($completedDays, $today),
            'cards_due' => FlashcardState::query()->where('user_id', $user->id)
                ->where('next_review_date', '<=', $today->toDateString())->count(),
            'next_deadline' => $this->nextDeadline($user, $today),
            'subjects' => $this->subjectProgress($user),
            'mastered_threshold' => $this->masteredThreshold(),
        ];
    }

    /** Minutes of completed study in the last seven days (including today). */
    private function weekMinutes(User $user, CarbonImmutable $today): int
    {
        return (int) StudyPlanItem::query()->where('user_id', $user->id)->where('status', 'completed')
            ->whereHas('plan', fn ($q) => $q->whereBetween('plan_date', [$today->subDays(6)->toDateString(), $today->toDateString()]))
            ->sum(DB::raw('COALESCE(actual_minutes, planned_minutes)'));
    }

    /** @return list<string> dates (Y-m-d) with at least one completed item, newest first */
    private function completedDays(User $user, CarbonImmutable $from, CarbonImmutable $to): array
    {
        return StudyPlanItem::query()->where('user_id', $user->id)->where('status', 'completed')
            ->whereHas('plan', fn ($q) => $q->whereBetween('plan_date', [$from->toDateString(), $to->toDateString()]))
            ->with('plan:id,plan_date')->get()
            ->map(fn (StudyPlanItem $i) => $i->plan?->plan_date?->toDateString())
            ->filter()->unique()->sortDesc()->values()->all();
    }

    /**
     * Consecutive days with completed study, counting back from today. Today does not have to be finished yet:
     * if today has nothing done, the streak still counts from yesterday.
     *
     * @param  list<string>  $days
     */
    private function streak(array $days, CarbonImmutable $today): int
    {
        $set = array_flip($days);
        $cursor = $today;
        if (! isset($set[$today->toDateString()])) {
            $cursor = $today->subDay();
        }

        $streak = 0;
        while (isset($set[$cursor->toDateString()])) {
            $streak++;
            $cursor = $cursor->subDay();
        }

        return $streak;
    }

    /** @return array{title: string, deadline: string, days_left: int, remaining_minutes: int}|null */
    private function nextDeadline(User $user, CarbonImmutable $today): ?array
    {
        $task = AcademicTask::query()->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])->where('deadline', '>=', $today->toDateString())
            ->orderBy('deadline')->first();

        if ($task === null) {
            return null;
        }

        return [
            'title' => (string) $task->title,
            'deadline' => $task->deadline->toDateString(),
            'days_left' => (int) $today->diffInDays(CarbonImmutable::parse($task->deadline), false),
            'remaining_minutes' => (int) $task->remaining_minutes,
        ];
    }

    /**
     * Each selected subject: average mastery across its topics, and how many topics have reached the mastered
     * threshold. Topics with no evidence yet count as not started.
     *
     * @return list<array{id: int, name: string, mastery: float, topics: int, mastered: int, started: int}>
     */
    private function subjectProgress(User $user): array
    {
        $subjectIds = $this->plans->selectedSubjectIds($user);
        if ($subjectIds === []) {
            return [];
        }

        $threshold = $this->masteredThreshold();

        return Subject::query()->whereIn('id', $subjectIds)->with('topics:id,subject_id')->orderBy('name')->get(['id', 'name'])
            ->map(function (Subject $subject) use ($user, $threshold) {
                $topicIds = $subject->topics->pluck('id');
                $masteries = TopicMastery::query()->where('user_id', $user->id)->whereIn('topic_id', $topicIds)->get();
                $total = $topicIds->count();
                $mean = $total === 0 ? 0.0 : $masteries->sum('mastery') / $total;

                return [
                    'id' => $subject->id,
                    'name' => $subject->name,
                    'mastery' => round($mean, 1),
                    'topics' => $total,
                    'mastered' => $masteries->where('mastery', '>=', $threshold)->count(),
                    'started' => $masteries->where('evidence_count', '>', 0)->count(),
                ];
            })->values()->all();
    }

    private function masteredThreshold(): float
    {
        $config = $this->plans->activeConfig();

        return (float) ($config['mastery']['mastered_threshold'] ?? 80);
    }
}
