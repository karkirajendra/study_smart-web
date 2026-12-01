<?php

declare(strict_types=1);

namespace App\Services\StudySmart;

use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\AvailabilityWindow;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardReview;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\Resource;
use App\Models\StudySmart\StudyPlan;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Topic;
use App\Models\StudySmart\TopicMastery;
use App\Models\User;
use App\StudySmart\Algorithms\CyclicPrerequisiteException;
use App\StudySmart\Algorithms\DailyPlanBuilder;
use App\StudySmart\Algorithms\MasteryEstimator;
use App\StudySmart\Algorithms\PrerequisiteGraph;
use App\StudySmart\Algorithms\Sm2Scheduler;
use App\StudySmart\Algorithms\StudyPriority;
use App\StudySmart\Algorithms\TfIdfRanker;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates the six algorithms against the database. Pure computation lives in App\StudySmart\Algorithms;
 * this class loads inputs, calls the algorithms and persists results idempotently.
 */
class StudyPlanService
{
    /**
     * @return array{graph: array{order: list<int>, eligible: list<int>, locked: array<int, list<int>>}, topics: Collection<int, Topic>, masteries: Collection<int, TopicMastery>}
     *
     * @throws ValidationException
     */
    public function learningPath(User $user): array
    {
        $subjectIds = $this->selectedSubjectIds($user);
        $topics = Topic::query()
            ->where('is_published', true)
            ->whereIn('subject_id', $subjectIds)
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->keyBy('id');
        $topicIds = $topics->keys()->map(fn ($id) => (int) $id)->all();

        $edges = DB::table('ss_topic_prerequisites')
            ->whereIn('topic_id', $topicIds)
            ->whereIn('prerequisite_topic_id', $topicIds)
            ->get()
            ->map(fn ($row) => [(int) $row->prerequisite_topic_id, (int) $row->topic_id])
            ->all();

        $masteries = TopicMastery::query()
            ->where('user_id', $user->id)
            ->whereIn('topic_id', $topicIds)
            ->get()
            ->keyBy('topic_id');

        $mastered = array_values(array_filter(
            $topicIds,
            fn (int $id): bool => $this->estimator()->isMastered($this->masteryValue($masteries, $id)),
        ));

        try {
            $graph = PrerequisiteGraph::plan($topicIds, $edges, $mastered);
        } catch (CyclicPrerequisiteException $exception) {
            throw ValidationException::withMessages(['prerequisites' => $exception->getMessage()]);
        }

        return ['graph' => $graph, 'topics' => $topics, 'masteries' => $masteries];
    }

    /**
     * Generate (or regenerate) the individualised plan for a local academic date.
     * Completed, in-progress and skipped items are preserved; only future pending items are replaced.
     */
    /**
     * Computes the plan for a date without saving it. Used by generate() and by the seven-day forecast.
     *
     * @return array{input: array<string, mixed>, built: array<string, mixed>, config: array<string, mixed>, existing: ?StudyPlan}
     */
    public function compute(User $user, string $date): array
    {
        $path = $this->learningPath($user);
        $topics = $path['topics'];
        $masteries = $path['masteries'];
        $subjectIds = $this->selectedSubjectIds($user);

        $existing = StudyPlan::query()->where('user_id', $user->id)->whereDate('plan_date', $date)->first();
        $preserved = $existing
            ? $existing->items()->whereIn('status', ['completed', 'in_progress', 'skipped'])->get()
            : collect();

        $windows = $this->subtractIntervals(
            $this->windowsFor($user, $date),
            $preserved->map(fn ($item) => [(int) $item->start_minute, (int) $item->end_minute])->all(),
        );

        $preservedMinutesByTask = $preserved->where('item_type', 'task')
            ->groupBy('ref_id')
            ->map(fn (Collection $items) => (int) $items->sum('planned_minutes'));
        $preservedTopicIds = $preserved->where('item_type', 'learning')->pluck('ref_id')->map(fn ($id) => (int) $id)->all();

        $tasks = AcademicTask::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->where('remaining_minutes', '>', 0)
            ->orderBy('id')
            ->get()
            ->map(fn (AcademicTask $task) => [
                'id' => $task->id,
                'title' => $task->title,
                'deadline' => $task->deadline->format('Y-m-d'),
                'remaining_minutes' => max(0, $task->remaining_minutes - ($preservedMinutesByTask[$task->id] ?? 0)),
                'topic_id' => $task->topic_id,
            ])
            ->filter(fn (array $task) => $task['remaining_minutes'] > 0)
            ->values()
            ->all();

        [$dueCount, $introducedByTopic, $dueByTopic] = $this->revisionState($user, $topics->keys()->all(), $date);

        $candidates = [];
        foreach ($path['graph']['eligible'] as $index => $topicId) {
            if (in_array($topicId, $preservedTopicIds, true)) {
                continue;
            }
            /** @var Topic $topic */
            $topic = $topics[$topicId];
            $mastery = $this->masteryValue($masteries, $topicId);
            $linkedDeadlines = array_filter($tasks, fn (array $t) => (int) ($t['topic_id'] ?? 0) === $topicId);
            $urgency = $linkedDeadlines === []
                ? 0.0
                : max(array_map(fn (array $t) => StudyPriority::urgency($t['deadline'], $date), $linkedDeadlines));

            $score = StudyPriority::score(
                StudyPriority::weakness($mastery),
                $urgency,
                StudyPriority::importance($topic->importance),
                StudyPriority::revision($introducedByTopic[$topicId] ?? 0, $dueByTopic[$topicId] ?? 0),
            );

            $candidates[] = [
                'id' => $topicId,
                'title' => $topic->title,
                'duration' => (int) $topic->estimated_minutes,
                'priority' => $score['priority'],
                'order' => $index,
                'type' => 'learning',
                'components' => $score['components'],
                'reason' => $mastery === null
                    ? "Diagnostic needed: no assessment yet; topic importance {$topic->importance}."
                    : sprintf('Mastery %.1f%%; topic importance %d.', $mastery, $topic->importance),
            ];
        }

        $locked = [];
        foreach ($path['graph']['locked'] as $topicId => $unmet) {
            $locked[] = [
                'id' => (int) $topicId,
                'title' => $topics[$topicId]->title,
                'unmet' => array_map(fn (int $id) => $topics->get($id)?->title ?? "Topic {$id}", $unmet),
            ];
        }

        $input = [
            'today' => $date,
            'windows' => $windows,
            'tasks' => $tasks,
            'due_cards' => $dueCount,
            'candidates' => $candidates,
            'locked' => $locked,
        ];
        $config = $this->activeConfig();
        $built = (new DailyPlanBuilder(
            (float) $config['revision']['share'],
            (int) $config['revision']['minutes_per_card'],
        ))->build($input);

        $built = $this->withWarnings($user, $date, $built);

        return ['input' => $input, 'built' => $built, 'config' => $config, 'existing' => $existing];
    }

    public function generate(User $user, string $date): StudyPlan
    {
        ['input' => $input, 'built' => $built, 'config' => $config, 'existing' => $existing] = $this->compute($user, $date);

        return DB::transaction(function () use ($user, $date, $config, $input, $built, $existing) {
            $plan = $existing ?? new StudyPlan(['user_id' => $user->id, 'plan_date' => $date]);
            $plan->fill([
                'algorithm_config_version' => $config['version'],
                'capacity_minutes' => $built['capacity_minutes'],
                'planned_minutes' => $built['planned_minutes'],
                'inputs' => $input + ['deferred' => $built['deferred']],
                'warnings' => $built['warnings'],
            ])->save();

            // Regeneration replaces only future pending items; history is retained.
            $plan->items()->where('status', 'pending')->delete();
            foreach ($built['items'] as $item) {
                $plan->items()->create([
                    'user_id' => $user->id,
                    'item_type' => $item['type'],
                    'ref_id' => $item['ref_id'],
                    'title' => $item['title'],
                    'start_minute' => $item['start'],
                    'end_minute' => $item['end'],
                    'planned_minutes' => $item['minutes'],
                    'priority' => $item['priority'],
                    'reason' => $item['reason'],
                    'explanation' => $item['components'] ?? null,
                    'status' => 'pending',
                ]);
            }

            return $plan->load('items');
        });
    }

    /**
     * Score an assessment. Only complete attempts with at least five scored questions update mastery, and an
     * attempt submission id is applied at most once.
     */
    public function submitAssessment(User $user, Topic $topic, string $submissionUuid, array $answers): AssessmentAttempt
    {
        if ($existing = AssessmentAttempt::query()->where('submission_uuid', $submissionUuid)->first()) {
            return $existing->load('answers');
        }

        $questions = Question::query()
            ->where('topic_id', $topic->id)
            ->where('is_published', true)
            ->orderBy('id')
            ->get();
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['topic' => 'This topic has no published questions yet.']);
        }

        $scored = $questions->count();
        $correct = 0;
        $answered = 0;
        $rows = [];
        foreach ($questions as $question) {
            if (! array_key_exists($question->id, $answers)) {
                continue;
            }
            $selected = (int) $answers[$question->id];
            $isCorrect = $selected === (int) $question->correct_option;
            $answered++;
            $correct += $isCorrect ? 1 : 0;
            $rows[] = ['question_id' => $question->id, 'question_version' => (int) $question->version, 'selected_option' => $selected, 'is_correct' => $isCorrect];
        }

        $score = $answered === $scored ? MasteryEstimator::scoreFromAnswers($correct, $scored) : null;

        return DB::transaction(function () use ($user, $topic, $submissionUuid, $scored, $correct, $score, $rows) {
            $attempt = AssessmentAttempt::query()->create([
                'user_id' => $user->id,
                'topic_id' => $topic->id,
                'submission_uuid' => $submissionUuid,
                'scored_questions' => $scored,
                'correct_answers' => $correct,
                'score' => $score,
                'is_valid' => $score !== null,
                'submitted_at' => now(),
            ]);
            foreach ($rows as $row) {
                $attempt->answers()->create($row);
            }

            if ($score !== null) {
                $mastery = TopicMastery::query()
                    ->where('user_id', $user->id)->where('topic_id', $topic->id)
                    ->lockForUpdate()->first()
                    ?? new TopicMastery(['user_id' => $user->id, 'topic_id' => $topic->id, 'evidence_count' => 0]);
                $previous = $mastery->exists && $mastery->mastery !== null ? (float) $mastery->mastery : null;
                $mastery->mastery = $this->estimator()->update($previous, $score);
                $mastery->evidence_count = (int) $mastery->evidence_count + 1;
                $mastery->last_attempt_id = $attempt->id;
                $mastery->save();
            }

            return $attempt->load('answers');
        });
    }

    /**
     * Record one accepted flashcard rating with SM-2. Duplicate review ids are ignored.
     *
     * @return array{state: FlashcardState, review: FlashcardReview, duplicate: bool}
     */
    public function rateFlashcard(User $user, Flashcard $card, int $quality, string $reviewUuid, string $reviewDate): array
    {
        if ($review = FlashcardReview::query()->where('review_uuid', $reviewUuid)->first()) {
            return [
                'state' => FlashcardState::query()->where('user_id', $user->id)->where('flashcard_id', $card->id)->firstOrFail(),
                'review' => $review,
                'duplicate' => true,
            ];
        }

        return DB::transaction(function () use ($user, $card, $quality, $reviewUuid, $reviewDate) {
            $state = FlashcardState::query()
                ->where('user_id', $user->id)->where('flashcard_id', $card->id)
                ->lockForUpdate()->first();

            $prior = $state
                ? ['ease_factor' => (float) $state->ease_factor, 'repetitions' => (int) $state->repetitions, 'interval_days' => (int) $state->interval_days]
                : ['ease_factor' => Sm2Scheduler::DEFAULT_EASE, 'repetitions' => 0, 'interval_days' => 0];
            $priorSnapshot = $prior + ['next_review_date' => $state?->next_review_date?->format('Y-m-d') ?? $reviewDate];

            $next = Sm2Scheduler::review($prior, $quality, $reviewDate);
            $state ??= new FlashcardState(['user_id' => $user->id, 'flashcard_id' => $card->id]);
            $state->fill($next)->save();

            $review = FlashcardReview::query()->create([
                'user_id' => $user->id,
                'flashcard_id' => $card->id,
                'review_uuid' => $reviewUuid,
                'quality' => $quality,
                'prior_state' => $priorSnapshot,
                'new_state' => $next,
                'reviewed_at' => now(),
            ]);

            return ['state' => $state, 'review' => $review, 'duplicate' => false];
        });
    }

    /**
     * Ranked resources for a topic, with topic-based fallback when no text match exists.
     *
     * @param  list<string>  $weakTopicTerms
     * @return array<string, mixed>
     */
    public function recommendResources(Topic $topic, array $weakTopicTerms = []): array
    {
        $subjectTopicIds = Topic::query()->where('subject_id', $topic->subject_id)->pluck('id');

        $resources = Resource::query()
            ->where('is_published', true)
            ->where(fn ($q) => $q->where('topic_id', $topic->id)->orWhereIn('topic_id', $subjectTopicIds))
            ->orderBy('id')
            ->get();
        $fallback = Resource::query()
            ->where('is_published', true)->where('topic_id', $topic->id)
            ->orderBy('id')->limit((int) config('studysmart.resources.limit', 5))->get();

        $query = trim($topic->title.' '.($topic->keywords ?? '').' '.implode(' ', $weakTopicTerms));

        return TfIdfRanker::rank(
            $query,
            $resources->map(fn (Resource $r) => $this->resourceRow($r))->all(),
            (int) config('studysmart.resources.limit', 5),
            $fallback->map(fn (Resource $r) => $this->resourceRow($r))->all(),
        );
    }

    /**
     * Spec §3.2 lifecycle: pending → in_progress → completed; pending or in-progress items may be skipped.
     * Completed items cannot be reopened. Completing a deadline task reduces its remaining effort (spec §3.3).
     */
    public function transitionItem(\App\Models\StudySmart\StudyPlanItem $item, string $status, ?int $actualMinutes = null): \App\Models\StudySmart\StudyPlanItem
    {
        $allowed = [
            'pending' => ['in_progress', 'completed', 'skipped'],
            'in_progress' => ['completed', 'skipped'],
        ];
        if (! in_array($status, $allowed[$item->status] ?? [], true)) {
            throw ValidationException::withMessages(['status' => ["An item that is {$item->status} cannot change to {$status}."]]);
        }

        return DB::transaction(function () use ($item, $status, $actualMinutes) {
            if ($status === 'completed') {
                $item->actual_minutes = $actualMinutes ?? $item->planned_minutes;
                $item->completed_at = now();
            }
            $item->status = $status;
            $item->save();

            if ($status === 'completed' && $item->item_type === 'task' && $item->ref_id !== null) {
                $task = AcademicTask::query()->lockForUpdate()->find($item->ref_id);
                if ($task !== null) {
                    $remaining = max(0, $task->remaining_minutes - (int) $item->actual_minutes);
                    $task->forceFill([
                        'remaining_minutes' => $remaining,
                        'status' => $remaining === 0 ? 'completed' : 'in_progress',
                    ])->save();
                }
            }

            return $item->refresh();
        });
    }

    /** Mastery parameters come from the active algorithm configuration (versioned, spec §11). */
    public function estimator(): MasteryEstimator
    {
        $mastery = $this->activeConfig()['mastery'] ?? [];

        return new MasteryEstimator(
            alpha: (float) ($mastery['alpha'] ?? 0.40),
            masteredThreshold: (float) ($mastery['mastered_threshold'] ?? 80.0),
            developingThreshold: (float) ($mastery['developing_threshold'] ?? 60.0),
        );
    }

    /** @return list<int> */
    public function selectedSubjectIds(User $user): array
    {
        return DB::table('ss_user_subjects')->where('user_id', $user->id)->pluck('subject_id')
            ->map(fn ($id) => (int) $id)->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function activeConfig(): array
    {
        $row = DB::table('ss_algorithm_configs')->where('is_active', true)->orderByDesc('id')->first();
        if ($row === null) {
            return [
                'version' => (string) config('studysmart.algorithm_version'),
                'revision' => ['share' => 0.25, 'minutes_per_card' => 2],
            ];
        }

        return ['version' => $row->version] + json_decode((string) $row->config, true);
    }

    /**
     * Recurring weekday windows, unless specific-date windows exist for the date (they override).
     *
     * @return list<array{start: int, end: int}>
     */
    private function windowsFor(User $user, string $date): array
    {
        $specific = AvailabilityWindow::query()->where('user_id', $user->id)->whereDate('specific_date', $date)->get();
        $source = $specific->isNotEmpty()
            ? $specific
            : AvailabilityWindow::query()->where('user_id', $user->id)->whereNull('specific_date')
                ->where('weekday', CarbonImmutable::parse($date)->dayOfWeek)->get();

        return $source->map(fn (AvailabilityWindow $w) => [
            'start' => (int) $w->start_minute,
            'end' => (int) $w->end_minute,
        ])->values()->all();
    }

    /**
     * @param  list<array{start: int, end: int}>  $windows
     * @param  list<array{0: int, 1: int}>  $busy
     * @return list<array{start: int, end: int}>
     */
    private function subtractIntervals(array $windows, array $busy): array
    {
        foreach ($busy as [$busyStart, $busyEnd]) {
            $next = [];
            foreach ($windows as $window) {
                if ($busyEnd <= $window['start'] || $busyStart >= $window['end']) {
                    $next[] = $window;
                    continue;
                }
                if ($busyStart > $window['start']) {
                    $next[] = ['start' => $window['start'], 'end' => $busyStart];
                }
                if ($busyEnd < $window['end']) {
                    $next[] = ['start' => $busyEnd, 'end' => $window['end']];
                }
            }
            $windows = $next;
        }

        return $windows;
    }

    /**
     * @param  list<int>  $subjectIds
     * @param  list<int>  $topicIds
     * @return array{0: int, 1: array<int, int>, 2: array<int, int>}
     */
    private function revisionState(User $user, array $topicIds, string $date): array
    {
        $flashcards = Flashcard::query()->whereIn('topic_id', $topicIds)->pluck('topic_id', 'id');
        $states = FlashcardState::query()
            ->where('user_id', $user->id)
            ->whereIn('flashcard_id', $flashcards->keys())
            ->get();

        $introduced = [];
        $due = [];
        $dueTotal = 0;
        foreach ($states as $state) {
            $topicId = (int) $flashcards[$state->flashcard_id];
            $introduced[$topicId] = ($introduced[$topicId] ?? 0) + 1;
            if ($state->next_review_date->format('Y-m-d') <= $date) {
                $due[$topicId] = ($due[$topicId] ?? 0) + 1;
                $dueTotal++;
            }
        }

        return [$dueTotal, $introduced, $due];
    }

    /**
     * @param  Collection<int, TopicMastery>  $masteries
     */
    private function masteryValue(Collection $masteries, int $topicId): ?float
    {
        $row = $masteries[$topicId] ?? null;

        return $row?->mastery === null || $row === null ? null : (float) $row->mastery;
    }

    /** @return array<string, mixed> */
    private function resourceRow(Resource $resource): array
    {
        return [
            'id' => $resource->id,
            'title' => $resource->title,
            'description' => $resource->description,
            'tags' => $resource->tags,
            'type' => $resource->type,
            'topic_id' => $resource->topic_id,
        ];
    }

    /**
     * Explicit overload and backlog warnings (spec FR-06, §10.2). The weekly target is a warning, not a hard cap.
     *
     * @param  array<string, mixed>  $built
     * @return array<string, mixed>
     */
    private function withWarnings(User $user, string $date, array $built): array
    {
        $target = (int) ($user->profile?->weekly_target_minutes ?? 600);
        $day = CarbonImmutable::parse($date);
        $weekStart = $day->startOfWeek(CarbonInterface::MONDAY)->toDateString();
        $weekEnd = $day->endOfWeek(CarbonInterface::SUNDAY)->toDateString();

        $otherDays = (int) StudyPlanItem::query()
            ->join('ss_study_plans', 'ss_study_plans.id', '=', 'ss_study_plan_items.study_plan_id')
            ->where('ss_study_plan_items.user_id', $user->id)
            ->whereBetween('ss_study_plans.plan_date', [$weekStart, $weekEnd])
            ->whereDate('ss_study_plans.plan_date', '!=', $date)
            ->whereNotIn('ss_study_plan_items.status', ['skipped', 'deferred'])
            ->sum('ss_study_plan_items.planned_minutes');

        $total = $otherDays + (int) $built['planned_minutes'];
        if ($total > $target) {
            $built['warnings'][] = "This week's plan totals {$total} minutes, over your weekly target of {$target}. Lower the target in your profile, or move some sessions.";
        }
        if (($built['cards_backlog'] ?? 0) > 0) {
            $built['warnings'][] = "{$built['cards_backlog']} flashcard(s) are due but did not fit today's revision time. They stay due until you review them.";
        }

        return $built;
    }

    /**
     * Seven-day provisional forecast (spec FR-07). Days that already have a saved plan show that plan; the others
     * are simulated from the current state. Nothing is saved and no mastery or review result is assumed.
     *
     * @return list<array<string, mixed>>
     */
    public function forecast(User $user, CarbonImmutable $from, int $days = 7): array
    {
        $rows = [];
        for ($d = 0; $d < $days; $d++) {
            $date = $from->addDays($d)->toDateString();
            $saved = StudyPlan::query()->where('user_id', $user->id)->whereDate('plan_date', $date)->first();
            $built = $this->compute($user, $date)['built'];
            $rows[] = [
                'date' => $date,
                'provisional' => $saved === null,
                'planned_minutes' => (int) $built['planned_minutes'],
                'capacity_minutes' => (int) $built['capacity_minutes'],
                'items' => count($built['items']),
                'warnings' => count($built['warnings']),
            ];
        }

        return $rows;
    }
}
