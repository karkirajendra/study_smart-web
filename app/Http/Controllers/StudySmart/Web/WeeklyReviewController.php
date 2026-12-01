<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Services\StudySmart\Review\WeeklyReview;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** "How did last week's plan go?": predicted against actual, with plain advice. */
class WeeklyReviewController extends Controller
{
    public function show(Request $request, WeeklyReview $review): Response
    {
        $user = $request->user();
        $today = CarbonImmutable::now($user->timezone ?? 'UTC')->startOfDay();

        return Inertia::render('WeeklyReview', ['review' => $review->forUser($user, $today)]);
    }
}
