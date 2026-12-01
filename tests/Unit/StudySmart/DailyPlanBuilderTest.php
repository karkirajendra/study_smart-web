<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\DailyPlanBuilder;
use PHPUnit\Framework\TestCase;

class DailyPlanBuilderTest extends TestCase
{
    /** Spec 12.1: Student A has 120 minutes, a 30-minute assignment due tomorrow, ten cards due. */
    public function test_spec_student_a_scenario_totals_120_minutes(): void
    {
        $plan = (new DailyPlanBuilder())->build([
            'today' => '2026-12-01',
            'windows' => [['start' => 540, 'end' => 660]],
            'tasks' => [['id' => 'assignment', 'title' => 'Assignment', 'deadline' => '2026-12-02', 'remaining_minutes' => 30]],
            'due_cards' => 10,
            'candidates' => [
                ['id' => 'sql', 'title' => 'SQL joins', 'duration' => 40, 'priority' => 80],
                ['id' => 'java', 'title' => 'Java OOP', 'duration' => 30, 'priority' => 65],
                ['id' => 'os', 'title' => 'OS practice', 'duration' => 50, 'priority' => 85],
            ],
        ]);

        $this->assertSame(120, $plan['planned_minutes']);
        $this->assertSame(30, $plan['urgent_minutes']);
        $this->assertSame(20, $plan['review_minutes']);
        $this->assertSame(10, $plan['cards_planned']);
        $this->assertSame(70, $plan['optional_minutes']);
        $this->assertSame(['Assignment', 'Flashcard review (10 cards)', 'Java OOP', 'SQL joins'], array_column($plan['items'], 'title'));
        $this->assertSame([540, 570, 590, 620], array_column($plan['items'], 'start'));
        $this->assertSame(['os'], array_column($plan['deferred'], 'ref_id'));
        $this->assertSame(0, $plan['idle_minutes']);
    }

    public function test_items_never_overlap_and_stay_inside_windows(): void
    {
        $plan = (new DailyPlanBuilder())->build([
            'today' => '2026-12-01',
            'windows' => [['start' => 480, 'end' => 540], ['start' => 600, 'end' => 720]],
            'candidates' => [
                ['id' => 'a', 'title' => 'A', 'duration' => 45, 'priority' => 10],
                ['id' => 'b', 'title' => 'B', 'duration' => 60, 'priority' => 20],
            ],
        ]);

        $previousEnd = 0;
        foreach ($plan['items'] as $item) {
            $this->assertGreaterThanOrEqual($previousEnd, $item['start']);
            $previousEnd = $item['end'];
        }
        $this->assertLessThanOrEqual(1440, $previousEnd);
    }

    public function test_zero_availability_returns_empty_plan_with_reason(): void
    {
        $plan = (new DailyPlanBuilder())->build([
            'today' => '2026-12-01',
            'windows' => [],
            'tasks' => [['id' => 'x', 'deadline' => '2026-12-02', 'remaining_minutes' => 30]],
            'due_cards' => 3,
        ]);

        $this->assertSame([], $plan['items']);
        $this->assertSame(0, $plan['capacity_minutes']);
        $this->assertStringContainsString('No availability', implode(' ', $plan['warnings']));
    }

    public function test_locked_topics_are_reported_with_unmet_prerequisites(): void
    {
        $plan = (new DailyPlanBuilder())->build([
            'today' => '2026-12-01',
            'windows' => [['start' => 540, 'end' => 600]],
            'locked' => [['id' => 3, 'title' => 'Trees', 'unmet' => ['Linked Lists']]],
        ]);

        $this->assertSame([], $plan['items']);
        $this->assertStringContainsString('Locked', $plan['deferred'][0]['reason']);
    }

    public function test_overlapping_windows_are_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new DailyPlanBuilder())->build([
            'today' => '2026-12-01',
            'windows' => [['start' => 540, 'end' => 600], ['start' => 580, 'end' => 620]],
        ]);
    }
}
