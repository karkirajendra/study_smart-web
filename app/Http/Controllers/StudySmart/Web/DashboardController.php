<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\StudyPlan;
use App\Services\StudySmart\Dashboard\StudentSummary;
use App\Services\StudySmart\StudyPlanService;
use App\Support\StudySmart\PlanPresenter;
use Illuminate\Http\Request;
use Carbon\CarbonImmutable;
use Inertia\Inertia;
use Inertia\Response;

/** Today's plan, due reviews and deadlines (spec FR-06, FR-07, FR-11). */
class DashboardController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $date = now($user->timezone ?? 'UTC')->toDateString();

        $plan = StudyPlan::query()->where('user_id', $user->id)->whereDate('plan_date', $date)->with('items')->first()
            ?? $this->service->generate($user, $date)->load('items');

        return Inertia::render('Dashboard', [
            'date' => $date,
            'plan' => PlanPresenter::present($plan),
            'due_reviews' => FlashcardState::query()->where('user_id', $user->id)
                ->where('next_review_date', '<=', $date)->count(),
            'deadlines' => AcademicTask::query()->where('user_id', $user->id)
                ->whereIn('status', ['pending', 'in_progress'])->where('deadline', '>=', $date)
                ->orderBy('deadline')->limit(5)->get(['id', 'title', 'deadline', 'remaining_minutes']),
            'has_subjects' => $this->service->selectedSubjectIds($user) !== [],
            'missed' => app(\App\Services\StudySmart\Review\CatchUp::class)->missed($user, now($user->timezone ?? 'UTC')->startOfDay()->toImmutable()),
            'forecast' => $this->service->forecast($user, now($user->timezone ?? 'UTC')->startOfDay()->toImmutable()),
            'summary' => app(StudentSummary::class)->for($user, CarbonImmutable::parse($date)),
            'greeting' => $user->name,
        ]);
    }
}
