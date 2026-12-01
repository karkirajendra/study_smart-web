<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AvailabilityWindow;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Services\StudySmart\StudyPlanService;
use App\Support\StudySmart\PlanPresenter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

/** Subjects, learning path, availability and academic tasks (spec FR-01, FR-02, FR-04, FR-05). */
class CatalogController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function subjects(Request $request): Response
    {
        $selected = $this->service->selectedSubjectIds($request->user());

        return Inertia::render('Subjects', [
            'selected' => $selected,
            'subjects' => Subject::query()->where('is_published', true)->orderBy('name')->get()->map(fn (Subject $s) => [
                'id' => $s->id,
                'name' => $s->name,
                'description' => $s->description,
                'topic_count' => Topic::query()->where('subject_id', $s->id)->where('is_published', true)->count(),
            ])->values(),
        ]);
    }

    public function selectSubjects(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subject_ids' => ['present', 'array'],
            'subject_ids.*' => ['integer', 'exists:ss_subjects,id'],
        ]);
        $user = $request->user();
        $ids = array_values(array_unique(array_map('intval', $data['subject_ids'])));

        DB::transaction(function () use ($user, $ids) {
            DB::table('ss_user_subjects')->where('user_id', $user->id)->delete();
            if ($ids !== []) {
                DB::table('ss_user_subjects')->insert(array_map(fn (int $id) => ['user_id' => $user->id, 'subject_id' => $id], $ids));
            }
        });

        return back()->with('status', 'Subjects saved. Your plan will use them from now on.');
    }

    public function learningPath(Request $request): Response
    {
        $path = $this->service->learningPath($request->user());
        $titles = $path['topics']->mapWithKeys(fn (Topic $t) => [$t->id => $t->title]);

        return Inertia::render('LearningPath', [
            'eligible' => collect($path['graph']['eligible'])->map(fn ($id) => ['id' => $id, 'title' => $titles[$id] ?? ''])->values(),
            'locked' => collect($path['graph']['locked'])->map(fn (array $unmet, $id) => [
                'id' => (int) $id,
                'title' => $titles[$id] ?? '',
                'unmet' => array_map(fn (int $p) => $titles[$p] ?? '', $unmet),
            ])->values(),
            'mastered' => $path['masteries']->filter(fn ($m) => $m->mastery !== null && (float) $m->mastery >= 80)
                ->keys()->map(fn ($id) => ['id' => (int) $id, 'title' => $titles[$id] ?? ''])->values(),
        ]);
    }

    public function availability(Request $request): Response
    {
        return Inertia::render('Availability', [
            'weekly' => AvailabilityWindow::query()->where('user_id', $request->user()->id)->whereNull('specific_date')
                ->orderBy('weekday')->orderBy('start_minute')->get(['id', 'weekday', 'start_minute', 'end_minute']),
            'dated' => AvailabilityWindow::query()->where('user_id', $request->user()->id)->whereNotNull('specific_date')
                ->orderBy('specific_date')->orderBy('start_minute')->get(['id', 'specific_date', 'start_minute', 'end_minute']),
        ]);
    }

    /** Replaces the weekly pattern and date overrides in one save (non-overlap is validated by the planner). */
    public function saveAvailability(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'weekly' => ['present', 'array', 'max:70'],
            'weekly.*.weekday' => ['required', 'integer', 'between:0,6'],
            'weekly.*.start_minute' => ['required', 'integer', 'between:0,1439'],
            'weekly.*.end_minute' => ['required', 'integer', 'between:1,1440', 'gt:weekly.*.start_minute'],
            'dated' => ['present', 'array', 'max:70'],
            'dated.*.specific_date' => ['required', 'date_format:Y-m-d'],
            'dated.*.start_minute' => ['required', 'integer', 'between:0,1439'],
            'dated.*.end_minute' => ['required', 'integer', 'between:1,1440', 'gt:dated.*.start_minute'],
        ]);
        $user = $request->user();

        DB::transaction(function () use ($user, $data) {
            AvailabilityWindow::query()->where('user_id', $user->id)->delete();
            foreach ($data['weekly'] as $w) {
                AvailabilityWindow::query()->create($w + ['user_id' => $user->id]);
            }
            foreach ($data['dated'] as $d) {
                AvailabilityWindow::query()->create($d + ['user_id' => $user->id]);
            }
        });

        return back()->with('status', 'Availability saved.');
    }

    public function tasks(Request $request): Response
    {
        return Inertia::render('Tasks', [
            'tasks' => AcademicTask::query()->where('user_id', $request->user()->id)
                ->orderBy('deadline')->orderBy('id')->get(),
            'topics' => Topic::query()->whereIn('subject_id', $this->service->selectedSubjectIds($request->user()))
                ->orderBy('title')->get(['id', 'title']),
        ]);
    }

    public function updateTask(Request $request, AcademicTask $task): RedirectResponse
    {
        abort_unless($task->user_id === $request->user()->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'remaining_minutes' => ['required', 'integer', 'between:0,100000'],
            'status' => ['required', 'in:pending,in_progress,completed'],
        ]);
        // Remaining effort of zero means the work is finished, whatever status was sent.
        if ($data['remaining_minutes'] === 0) {
            $data['status'] = 'completed';
        }
        $task->update($data);

        return back()->with('status', 'Task updated. Regenerate today\'s plan to use the new effort or deadline.');
    }

    public function storeTask(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'kind' => ['required', 'in:assignment,exam_preparation'],
            'deadline' => ['required', 'date_format:Y-m-d'],
            'exam_date' => ['nullable', 'date_format:Y-m-d'],
            'remaining_minutes' => ['required', 'integer', 'between:1,100000'],
            'topic_id' => ['nullable', 'integer', 'exists:ss_topics,id'],
        ]);
        AcademicTask::query()->create($data + ['user_id' => $request->user()->id, 'status' => 'pending']);

        return back()->with('status', 'Task added.');
    }
}
