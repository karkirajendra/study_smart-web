<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\Topic;
use App\Models\StudySmart\TopicMastery;
use App\Services\StudySmart\StudyPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Topic study page: resources (FR-10), mastery (FR-03) and the assessment form. */
class LearningController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function show(Request $request, Topic $topic): Response
    {
        $this->authorizeTopic($request, $topic);
        $user = $request->user();

        $mastery = TopicMastery::query()->where('user_id', $user->id)->where('topic_id', $topic->id)->first();
        $recommendations = $this->service->recommendResources($topic);

        return Inertia::render('Topic', [
            'topic' => $topic->only(['id', 'title', 'description', 'estimated_minutes']),
            'mastery' => $mastery?->mastery !== null ? round((float) $mastery->mastery, 1) : null,
            'status' => $this->service->estimator()->status($mastery?->mastery !== null ? (float) $mastery->mastery : null),
            // Correct answers are never sent to the browser (spec §2.3).
            'questions' => Question::query()->where('topic_id', $topic->id)->where('is_published', true)->orderBy('id')
                ->get()->map(fn (Question $q) => ['id' => $q->id, 'question' => $q->question, 'options' => $q->options])->values(),
            'resources' => $recommendations['results'],
            'resources_fallback' => $recommendations['fallback'],
            'last_attempt' => AssessmentAttempt::query()->where('user_id', $user->id)->where('topic_id', $topic->id)
                ->latest('submitted_at')->first(['score', 'scored_questions', 'correct_answers', 'is_valid', 'submitted_at']),
        ]);
    }

    public function submit(Request $request, Topic $topic): RedirectResponse
    {
        $this->authorizeTopic($request, $topic);
        $data = $request->validate([
            'submission_uuid' => ['required', 'uuid'],
            'answers' => ['required', 'array'],
            'answers.*' => ['integer', 'min:0', 'max:9'],
        ]);

        $attempt = $this->service->submitAssessment($request->user(), $topic, $data['submission_uuid'], $data['answers']);
        $message = $attempt->is_valid
            ? 'Score '.round((float) $attempt->score, 1).'%. Your mastery has been updated.'
            : 'Answer every question to update your mastery. Your attempt was saved.';

        return redirect()->route('studysmart.topics.show', $topic)->with('status', $message);
    }

    private function authorizeTopic(Request $request, Topic $topic): void
    {
        abort_unless(
            $topic->is_published && in_array($topic->subject_id, $this->service->selectedSubjectIds($request->user()), true),
            404,
        );
    }
}
