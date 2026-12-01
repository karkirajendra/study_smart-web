<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\Sm2Scheduler;
use PHPUnit\Framework\TestCase;

class Sm2SchedulerTest extends TestCase
{
    public function test_spec_worked_example_ease_and_intervals(): void
    {
        $state = ['ease_factor' => 2.5, 'repetitions' => 0, 'interval_days' => 0];

        $state = Sm2Scheduler::review($state, 5, '2026-12-01');
        $this->assertEqualsWithDelta(2.6, $state['ease_factor'], 1e-9);
        $this->assertSame(1, $state['interval_days']);
        $this->assertSame('2026-12-02', $state['next_review_date']);

        $state = Sm2Scheduler::review($state, 5, '2026-12-02');
        $this->assertEqualsWithDelta(2.7, $state['ease_factor'], 1e-9);
        $this->assertSame(6, $state['interval_days']);

        $state = Sm2Scheduler::review($state, 5, '2026-12-08');
        $this->assertEqualsWithDelta(2.8, $state['ease_factor'], 1e-9);
        $this->assertSame(17, $state['interval_days']);
        $this->assertSame(3, $state['repetitions']);

        $state = Sm2Scheduler::review($state, 2, '2026-12-25');
        $this->assertEqualsWithDelta(2.48, $state['ease_factor'], 1e-9);
        $this->assertSame(0, $state['repetitions']);
        $this->assertSame(1, $state['interval_days']);
        $this->assertSame('2026-12-26', $state['next_review_date']);
    }

    public function test_ease_factor_never_drops_below_minimum(): void
    {
        $state = Sm2Scheduler::review(['ease_factor' => 1.3, 'repetitions' => 2, 'interval_days' => 6], 0, '2026-12-01');

        $this->assertEqualsWithDelta(1.3, $state['ease_factor'], 1e-9);
    }

    public function test_due_cards_are_ordered_by_due_date_then_ease_then_id(): void
    {
        $cards = [
            ['id' => 'late', 'next_review_date' => '2026-12-05', 'ease_factor' => 2.5],
            ['id' => 'tie-hard', 'next_review_date' => '2026-11-30', 'ease_factor' => 1.8],
            ['id' => 'tie-easy', 'next_review_date' => '2026-11-30', 'ease_factor' => 2.6],
            ['id' => 'today', 'next_review_date' => '2026-12-01', 'ease_factor' => 2.5],
        ];

        $due = Sm2Scheduler::dueCards($cards, '2026-12-01');

        $this->assertSame(['tie-hard', 'tie-easy', 'today'], array_column($due, 'id'));
    }
}
