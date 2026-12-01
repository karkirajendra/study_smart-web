<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\AvailabilityWindow;
use App\Models\StudySmart\Topic;
use App\Services\StudySmart\StudyPlanService;
use Inertia\Inertia;
use Inertia\Response;

/** First-run checklist (spec FR-01, §10.1): subjects, availability, goals, then a first diagnostic assessment. */
class OnboardingController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function __invoke(\Illuminate\Http\Request $request): Response
    {
        $user = $request->user();
        $subjects = $this->service->selectedSubjectIds($user);
        $profile = $user->profile;
        $firstTopic = Topic::query()->where('is_published', true)->whereIn('subject_id', $subjects)
            ->orderBy('sort_order')->orderBy('id')->first();
        $diagnosed = $firstTopic && AssessmentAttempt::query()->where('user_id', $user->id)
            ->where('topic_id', $firstTopic->id)->exists();

        $steps = [
            ['key' => 'subjects', 'title' => 'Choose your subjects', 'done' => $subjects !== [], 'href' => route('studysmart.subjects')],
            ['key' => 'availability', 'title' => 'Tell us when you can study', 'done' => AvailabilityWindow::query()->where('user_id', $user->id)->exists(), 'href' => route('studysmart.availability')],
            ['key' => 'goals', 'title' => 'Set your goals and weekly target', 'done' => (bool) $profile?->goals, 'href' => route('studysmart.profile')],
            ['key' => 'diagnostic', 'title' => 'Take a first quiz so we can see where you start', 'done' => $diagnosed, 'href' => $firstTopic ? route('studysmart.topics.show', $firstTopic) : null],
        ];

        return Inertia::render('Onboarding', [
            'steps' => $steps,
            'complete' => collect($steps)->every(fn (array $s) => $s['done']),
        ]);
    }
}
