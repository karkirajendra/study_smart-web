<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AvailabilityWindow;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\StudyPlan;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use App\Services\StudySmart\StudyPlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Student-facing StudySmart API (spec §2.1). Every action is scoped to the authenticated student.
 */
class StudySmartController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function subjects(): JsonResponse
    {
        $subjects = Subject::query()->where('is_published', true)->orderBy('name')->get()->map(fn (Subject $s) => [
            'id' => $s->id,
            'name' => $s->name,
            'topics' => Topic::query()->where('subject_id', $s->id)->where('is_published', true)
                ->orderBy('sort_order')->orderBy('id')
                ->get(['id', 'title', 'estimated_minutes', 'importance'])->all(),
        ]);

        return response()->json(['data' => $subjects]);
    }

    public function selectSubjects(Request $request): JsonResponse
    {
        $data = $request->validate([
            'subject_ids' => ['required', 'array', 'min:1'],
            'subject_ids.*' => ['integer', 'exists:ss_subjects,id'],
        ]);

        DB::transaction(function () use ($request, $data) {
            DB::table('ss_user_subjects')->where('user_id', $request->user()->id)->delete();
            DB::table('ss_user_subjects')->insert(array_map(
                fn (int $id) => ['user_id' => $request->user()->id, 'subject_id' => $id],
                array_unique($data['subject_ids']),
            ));
        });

        return response()->json(['subject_ids' => array_values(array_unique($data['subject_ids']))]);
    }

    public function learningPath(Request $request): JsonResponse
    {
        $path = $this->service->learningPath($request->user());
        $titles = $path['topics']->mapWithKeys(fn (Topic $t) => [$t->id => $t->title]);

        return response()->json(['data' => [
            'order' => $path['graph']['order'],
            'eligible' => $path['graph']['eligible'],
            'locked' => collect($path['graph']['locked'])->map(fn (array $unmet, int $id) => [
                'topic_id' => $id,
                'title' => $titles[$id] ?? null,
                'unmet' => array_map(fn (int $p) => $titles[$p] ?? null, $unmet),
            ])->values(),
        ]]);
    }

    /**
     * Replace the student's availability. Recurring windows use weekday (0 = Sunday); date windows use specific_date.
     */
    public function storeAvailability(Request $request): JsonResponse
    {
        $data = $request->validate([
            'windows' => ['required', 'array', 'max:50'],
            'windows.*.weekday' => ['nullable', 'integer', 'between:0,6', 'required_without:windows.*.specific_date'],
            'windows.*.specific_date' => ['nullable', 'date_format:Y-m-d', 'required_without:windows.*.weekday'],
            'windows.*.start_minute' => ['required', 'integer', 'between:0,1439'],
            'windows.*.end_minute' => ['required', 'integer', 'between:1,1440', 'gt:windows.*.start_minute'],
        ]);

        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            AvailabilityWindow::query()->where('user_id', $user->id)->delete();
            foreach ($data['windows'] as $window) {
                AvailabilityWindow::query()->create($window + ['user_id' => $user->id]);
            }
        });

        return response()->json(['saved' => count($data['windows'])]);
    }

    public function storeTask(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'kind' => ['required', 'in:assignment,exam_preparation'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'exam_date' => ['nullable', 'date_format:Y-m-d', 'required_if:kind,exam_preparation'],
            'remaining_minutes' => ['required', 'integer', 'between:1,100000'],
            'subject_id' => ['nullable', 'integer', 'exists:ss_subjects,id'],
            'topic_id' => ['nullable', 'integer', 'exists:ss_topics,id'],
        ]);

        $task = AcademicTask::query()->create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);

        return response()->json(['data' => $task], 201);
    }

    public function tasks(Request $request): JsonResponse
    {
        return response()->json(['data' => AcademicTask::query()->where('user_id', $request->user()->id)
            ->orderBy('deadline')->orderBy('id')->get()]);
    }

    public function generatePlan(Request $request): JsonResponse
    {
        $data = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $data['date'] ?? now()->format('Y-m-d');

        $plan = $this->service->generate($request->user(), $date);

        return response()->json(['data' => $this->planPayload($plan)]);
    }

    public function showPlan(Request $request, string $date): JsonResponse
    {
        $plan = StudyPlan::query()->where('user_id', $request->user()->id)->whereDate('plan_date', $date)
            ->with('items')->first();
        if ($plan === null) {
            return response()->json(['message' => 'No plan for this date yet. Generate one with POST /plans.'], 404);
        }

        return response()->json(['data' => $this->planPayload($plan)]);
    }

    public function submitAssessment(Request $request, Topic $topic): JsonResponse
    {
        $data = $request->validate([
            'submission_uuid' => ['required', 'uuid'],
            'answers' => ['required', 'array'],
            'answers.*' => ['integer', 'min:0', 'max:9'],
        ]);

        $attempt = $this->service->submitAssessment($request->user(), $topic, $data['submission_uuid'], $data['answers']);

        return response()->json(['data' => $attempt]);
    }

    public function dueReviews(Request $request): JsonResponse
    {
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? now()->format('Y-m-d');

        $states = FlashcardState::query()
            ->where('user_id', $request->user()->id)
            ->where('next_review_date', '<=', $date)
            ->with('flashcard:id,topic_id,prompt')
            ->orderBy('next_review_date')->orderBy('ease_factor')->orderBy('id')
            ->get();

        return response()->json(['data' => $states->map(fn (FlashcardState $s) => [
            'flashcard_id' => $s->flashcard_id,
            'prompt' => $s->flashcard?->prompt,
            'next_review_date' => $s->next_review_date->format('Y-m-d'),
            'ease_factor' => (float) $s->ease_factor,
        ])->values()]);
    }

    public function rateFlashcard(Request $request, Flashcard $flashcard): JsonResponse
    {
        $data = $request->validate([
            'quality' => ['required', 'integer', 'between:0,5'],
            'review_uuid' => ['required', 'uuid'],
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $result = $this->service->rateFlashcard(
            $request->user(),
            $flashcard,
            (int) $data['quality'],
            $data['review_uuid'],
            $data['date'] ?? now()->format('Y-m-d'),
        );

        return response()->json([
            'duplicate' => $result['duplicate'],
            'state' => [
                'ease_factor' => (float) $result['state']->ease_factor,
                'repetitions' => (int) $result['state']->repetitions,
                'interval_days' => (int) $result['state']->interval_days,
                'next_review_date' => $result['state']->next_review_date->format('Y-m-d'),
            ],
        ]);
    }

    public function recommendations(Request $request, Topic $topic): JsonResponse
    {
        $terms = $request->validate(['weak_topics' => ['nullable', 'array', 'max:10'], 'weak_topics.*' => ['string', 'max:190']])['weak_topics'] ?? [];

        return response()->json(['data' => $this->service->recommendResources($topic, $terms)]);
    }

    public function analytics(Request $request): JsonResponse
    {
        $user = $request->user();
        $today = now()->format('Y-m-d');

        $completed = DB::table('ss_study_plan_items')->where('user_id', $user->id)->where('status', 'completed');
        $items = DB::table('ss_study_plan_items')->where('user_id', $user->id)->whereIn('status', ['completed', 'pending', 'in_progress', 'skipped']);

        return response()->json(['data' => [
            'upcoming_deadlines' => AcademicTask::query()->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'in_progress'])->where('deadline', '>=', $today)
                ->orderBy('deadline')->limit(10)->get(['id', 'title', 'deadline', 'remaining_minutes']),
            'completion_rate' => $items->count() === 0 ? null : round(100 * $completed->count() / $items->count(), 1),
            'study_minutes' => (int) DB::table('ss_study_plan_items')->where('user_id', $user->id)->sum('actual_minutes'),
            'revision_backlog' => FlashcardState::query()->where('user_id', $user->id)->where('next_review_date', '<', $today)->count(),
            'mastery' => DB::table('ss_topic_masteries')->where('user_id', $user->id)->get(['topic_id', 'mastery', 'evidence_count']),
        ]]);
    }

    /** @return array<string, mixed> */
    private function planPayload(StudyPlan $plan): array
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
                'ref_id' => $item->ref_id,
                'title' => $item->title,
                'start_minute' => $item->start_minute,
                'end_minute' => $item->end_minute,
                'planned_minutes' => $item->planned_minutes,
                'priority' => $item->priority,
                'reason' => $item->reason,
                'status' => $item->status,
            ])->all(),
        ];
    }
}
