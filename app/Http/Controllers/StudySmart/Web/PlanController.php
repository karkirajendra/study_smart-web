<?php

declare(strict_types=1);

namespace App\Http\Controllers\StudySmart\Web;

use App\Http\Controllers\Controller;
use App\Models\StudySmart\StudyPlanItem;
use App\Services\StudySmart\StudyPlanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PlanController extends Controller
{
    public function __construct(private readonly StudyPlanService $service)
    {
    }

    /** Regenerate the plan for a date (FR-06). Completed and in-progress items are kept. */
    public function regenerate(Request $request): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d']]);
        $this->service->generate($request->user(), $data['date']);

        return back()->with('status', 'Plan updated for '.$data['date'].'.');
    }

    /** Moves a pending or in-progress item to another day (spec FR-08). The item is kept as deferred for the record. */
    public function reschedule(Request $request, StudyPlanItem $item): RedirectResponse
    {
        abort_unless($item->user_id === $request->user()->id, 404);
        abort_unless(in_array($item->status, ['pending', 'in_progress'], true), 422);
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today']]);

        DB::transaction(function () use ($item, $request, $data) {
            $item->forceFill(['status' => 'deferred'])->save();
            $this->service->generate($request->user(), $data['date']);
        });

        return back()->with('status', "Moved to {$data['date']}. It will appear there if the time fits.");
    }

    public function updateItem(Request $request, StudyPlanItem $item): RedirectResponse
    {
        if ($item->user_id !== $request->user()->id) {
            abort(404);
        }
        $data = $request->validate([
            'status' => ['required', 'in:in_progress,completed,skipped'],
            'actual_minutes' => ['nullable', 'integer', 'between:0,1440'],
        ]);

        $this->service->transitionItem($item, $data['status'], $data['actual_minutes'] ?? null);

        return back()->with('status', 'Item updated.');
    }
}
