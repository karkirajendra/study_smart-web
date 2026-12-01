<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardState;
use App\Services\StudySmart\StudyPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Due flashcard queue and SM-2 ratings (spec FR-09). */
class ReviewController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        $date = now($user->timezone ?? 'UTC')->toDateString();

        $due = FlashcardState::query()->where('user_id', $user->id)
            ->where('next_review_date', '<=', $date)
            ->with('flashcard:id,topic_id,prompt,answer')
            ->orderBy('next_review_date')->orderBy('ease_factor')->orderBy('id')
            ->get()
            ->filter(fn (FlashcardState $s) => $s->flashcard !== null)
            ->values();

        return Inertia::render('Reviews', [
            'date' => $date,
            'cards' => $due->map(fn (FlashcardState $s) => [
                'flashcard_id' => $s->flashcard_id,
                'prompt' => $s->flashcard->prompt,
                'answer' => $s->flashcard->answer,
            ])->all(),
        ]);
    }

    public function rate(Request $request, Flashcard $flashcard): RedirectResponse
    {
        $user = $request->user();
        abort_unless(
            $flashcard->topic && in_array($flashcard->topic->subject_id, $this->service->selectedSubjectIds($user), true),
            404,
        );
        $data = $request->validate([
            'quality' => ['required', 'integer', 'between:0,5'],
            'review_uuid' => ['required', 'uuid'],
        ]);

        $date = now($user->timezone ?? 'UTC')->toDateString();
        $this->service->rateFlashcard($user, $flashcard, (int) $data['quality'], $data['review_uuid'], $date);

        return back();
    }
}
