<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Topic;
use App\Models\StudySmart\TopicMastery;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\AcademicTask;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Personal analytics (spec FR-11): mastery, study minutes, completion rate, deadlines and backlog. */
class AnalyticsController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $date = now($user->timezone ?? 'UTC')->toDateString();
        $items = StudyPlanItem::query()->where('user_id', $user->id);
        $finished = (clone $items)->whereIn('status', ['completed', 'skipped'])->count();
        $total = (clone $items)->count();
        $titles = Topic::query()->pluck('title', 'id');

        return Inertia::render('Analytics', [
            'rhythm' => app(\App\Services\StudySmart\Review\StudyRhythm::class)->forUser($user, \Carbon\CarbonImmutable::now('UTC')),
            'mastery' => TopicMastery::query()->where('user_id', $user->id)->get()->map(fn (TopicMastery $m) => [
                'topic' => $titles[$m->topic_id] ?? 'Topic '.$m->topic_id,
                'mastery' => $m->mastery !== null ? round((float) $m->mastery, 1) : null,
                'evidence' => $m->evidence_count,
            ])->values(),
            'study_minutes' => (int) (clone $items)->sum('actual_minutes'),
            'completion_rate' => $total === 0 ? null : round(100 * (clone $items)->where('status', 'completed')->count() / $total, 1),
            'items_finished' => $finished,
            'revision_backlog' => FlashcardState::query()->where('user_id', $user->id)->where('next_review_date', '<', $date)->count(),
            'deadlines' => AcademicTask::query()->where('user_id', $user->id)->whereIn('status', ['pending', 'in_progress'])
                ->where('deadline', '>=', $date)->orderBy('deadline')->limit(10)->get(['id', 'title', 'deadline', 'remaining_minutes']),
        ]);
    }
}
