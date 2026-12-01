<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\KnapsackScheduler;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class KnapsackSchedulerTest extends TestCase
{
    private const WORKED_EXAMPLE = [
        ['id' => 'graphs', 'duration' => 60, 'priority' => 95],
        ['id' => 'sql', 'duration' => 40, 'priority' => 80],
        ['id' => 'java', 'duration' => 30, 'priority' => 65],
        ['id' => 'os', 'duration' => 50, 'priority' => 85],
        ['id' => 'net', 'duration' => 20, 'priority' => 30],
    ];

    public function test_spec_worked_example_selects_sql_java_and_os(): void
    {
        $result = KnapsackScheduler::select(self::WORKED_EXAMPLE, 120);

        // Output is in stable identifier order (spec: deterministic ties and reproducible processing).
        $this->assertSame(['java', 'os', 'sql'], $result['selected']);
        $this->assertSame(120, $result['total_duration']);
        $this->assertSame(230, $result['total_priority']);
        $this->assertSame(['graphs', 'net'], $result['deferred']);
    }

    public function test_matches_brute_force_optimum_on_random_small_fixtures(): void
    {
        mt_srand(20260601);
        for ($trial = 0; $trial < 200; $trial++) {
            $count = mt_rand(1, 9);
            $candidates = [];
            for ($i = 0; $i < $count; $i++) {
                $candidates[] = ['id' => 'c'.str_pad((string) $i, 2, '0', STR_PAD_LEFT), 'duration' => mt_rand(1, 40), 'priority' => mt_rand(0, 100)];
            }
            $capacity = mt_rand(0, 120);

            $result = KnapsackScheduler::select($candidates, $capacity);

            $best = 0;
            for ($mask = 0; $mask < (1 << $count); $mask++) {
                $duration = 0;
                $value = 0;
                for ($i = 0; $i < $count; $i++) {
                    if ($mask & (1 << $i)) {
                        $duration += $candidates[$i]['duration'];
                        $value += $candidates[$i]['priority'];
                    }
                }
                if ($duration <= $capacity && $value > $best) {
                    $best = $value;
                }
            }

            $this->assertSame($best, $result['total_priority'], "trial {$trial}");
            $this->assertLessThanOrEqual($capacity, $result['total_duration'], "trial {$trial}");
        }
    }

    public function test_ties_prefer_the_earlier_stable_id_and_exclude_the_current_item(): void
    {
        $result = KnapsackScheduler::select([
            ['id' => 'b', 'duration' => 10, 'priority' => 5],
            ['id' => 'a', 'duration' => 10, 'priority' => 5],
        ], 10);

        $this->assertSame(['a'], $result['selected']);
        $this->assertSame(['b'], $result['deferred']);
    }

    public function test_zero_capacity_and_empty_candidates_are_safe(): void
    {
        $this->assertSame([], KnapsackScheduler::select(self::WORKED_EXAMPLE, 0)['selected']);
        $this->assertSame([], KnapsackScheduler::select([], 60)['selected']);
    }

    public function test_invalid_durations_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        KnapsackScheduler::select([['id' => 'x', 'duration' => 0, 'priority' => 1]], 10);
    }

    public function test_multi_window_removes_selected_items_before_the_next_window(): void
    {
        $result = KnapsackScheduler::selectAcrossWindows(self::WORKED_EXAMPLE, [70, 50]);

        $this->assertSame([['java', 'sql'], ['os']], $result['per_window']);
        $this->assertSame(['graphs', 'net'], $result['deferred']);
    }
}
