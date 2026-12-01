<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Services\StudySmart\Review\CatchUp;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Moves missed work from the last week into today\'s plan, as far as today\'s time allows. */
class CatchUpController extends Controller
{
    public function apply(Request $request, CatchUp $catchUp): RedirectResponse
    {
        $user = $request->user();
        $today = CarbonImmutable::now($user->timezone ?? 'UTC')->startOfDay();
        $result = $catchUp->apply($user, $today);

        return back()->with('status', $result['deferred'] === 0
            ? 'Nothing was missed in the last week.'
            : "Rebuilt today's plan with {$result['today_items']} items. {$result['deferred']} missed items were carried over.");
    }
}
