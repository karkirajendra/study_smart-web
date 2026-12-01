<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Review;

use App\Models\StudySmart\StudyPlanItem;
use App\Models\User;
use Carbon\CarbonImmutable;

/**
 * When the student actually finishes work: counts of completed items by weekday (0 = Sunday) and hour, in the
 * student's own time zone, over the last four weeks.
 */
final class StudyRhythm
{
    /** @return array{matrix: list<list<int>>, max: int, total: int} */
    public function forUser(User $user, CarbonImmutable $now): array
    {
        $tz = $user->timezone ?? 'UTC';
        $matrix = array_fill(0, 7, array_fill(0, 24, 0));

        StudyPlanItem::query()->where('user_id', $user->id)->where('status', 'completed')
            ->whereNotNull('completed_at')->where('completed_at', '>=', $now->subWeeks(4))
            ->get(['completed_at'])
            ->each(function (StudyPlanItem $item) use (&$matrix, $tz) {
                $local = $item->completed_at->setTimezone($tz);
                $matrix[(int) $local->dayOfWeek][(int) $local->hour]++;
            });

        $flat = array_merge(...$matrix);

        return ['matrix' => $matrix, 'max' => max($flat), 'total' => array_sum($flat)];
    }
}
