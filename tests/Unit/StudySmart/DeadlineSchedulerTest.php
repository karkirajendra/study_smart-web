<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\DeadlineScheduler;
use PHPUnit\Framework\TestCase;

class DeadlineSchedulerTest extends TestCase
{
    private const TODAY = '2026-12-01';

    public function test_spec_example_reserves_assignment_then_exam_preparation(): void
    {
        $tasks = [
            ['id' => 'C', 'deadline' => '2026-12-06', 'remaining_minutes' => 40],
            ['id' => 'B', 'deadline' => '2026-12-03', 'remaining_minutes' => 45],
            ['id' => 'A', 'deadline' => '2026-12-02', 'remaining_minutes' => 30],
        ];

        $result = (new DeadlineScheduler())->plan($tasks, self::TODAY, 90);

        $this->assertSame(['A', 'B'], $result['urgent_order']);
        $this->assertSame(75, $result['used_minutes']);
        $this->assertSame(15, $result['remaining_minutes']);
        $this->assertSame(['C'], $result['optional_candidates']);
        $this->assertSame([], $result['unallocated']);
    }

    public function test_insufficient_capacity_reports_deadline_risk_and_remaining_work(): void
    {
        $tasks = [['id' => 'A', 'deadline' => '2026-12-02', 'remaining_minutes' => 100]];

        $result = (new DeadlineScheduler())->plan($tasks, self::TODAY, 70);

        $this->assertSame(60, $result['used_minutes']);
        $this->assertSame([['task_id' => 'A', 'minutes' => 40]], $result['unallocated']);
        $this->assertNotEmpty($result['warnings']);
    }

    public function test_overdue_work_is_visible_and_scheduled_first(): void
    {
        $tasks = [
            ['id' => 'future', 'deadline' => '2026-12-02', 'remaining_minutes' => 20],
            ['id' => 'late', 'deadline' => '2026-11-28', 'remaining_minutes' => 20],
        ];

        $result = (new DeadlineScheduler())->plan($tasks, self::TODAY, 100);

        $this->assertSame(['late', 'future'], $result['urgent_order']);
        $this->assertSame(['late'], $result['overdue']);
        $this->assertStringContainsString('overdue', implode(' ', $result['warnings']));
    }

    public function test_completed_tasks_are_ignored_and_zero_capacity_handled(): void
    {
        $tasks = [['id' => 'A', 'deadline' => '2026-12-02', 'remaining_minutes' => 0]];

        $result = (new DeadlineScheduler())->plan($tasks, self::TODAY, 0);

        $this->assertSame([], $result['urgent_order']);
        $this->assertSame(0, $result['used_minutes']);
    }

    public function test_work_is_split_into_blocks_of_at_most_sixty_minutes(): void
    {
        $this->assertSame([60, 5], DeadlineScheduler::split(65));
        $this->assertSame([60, 60, 30], DeadlineScheduler::split(150));
        $this->assertSame([], DeadlineScheduler::split(0));
    }
}
