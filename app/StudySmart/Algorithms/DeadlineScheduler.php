<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Algorithm 3 — Deadline prioritisation (Earliest Deadline First, used as a heuristic).
 *
 * Input tasks: ['id' => int|string, 'deadline' => 'Y-m-d', 'remaining_minutes' => int].
 * Urgent = unfinished and due within the urgency horizon (default: today or the next two calendar days),
 * overdue tasks included. Urgent work is split into blocks of at most 60 minutes and allocated in EDF order.
 */
final class DeadlineScheduler
{
    public const MAX_BLOCK_MINUTES = 60;

    public function __construct(private readonly int $urgencyHorizonDays = 2)
    {
    }

    /**
     * @param  list<array{id: int|string, deadline: string, remaining_minutes: int}>  $tasks
     * @return array{
     *     urgent_order: list<int|string>,
     *     allocations: list<array{task_id: int|string, minutes: int}>,
     *     used_minutes: int,
     *     remaining_minutes: int,
     *     unallocated: list<array{task_id: int|string, minutes: int}>,
     *     overdue: list<int|string>,
     *     optional_candidates: list<int|string>,
     *     warnings: list<string>
     * }
     */
    public function plan(array $tasks, string $today, int $capacityMinutes): array
    {
        if ($capacityMinutes < 0) {
            throw new InvalidArgumentException('Capacity cannot be negative.');
        }
        $todayDate = $this->date($today);
        $horizon = $todayDate->modify("+{$this->urgencyHorizonDays} days");

        $urgent = [];
        $overdue = [];
        $optional = [];

        foreach ($tasks as $task) {
            $minutes = (int) $task['remaining_minutes'];
            if ($minutes <= 0) {
                continue; // completed or empty work is not scheduled
            }
            $deadline = $this->date($task['deadline']);
            if ($deadline < $todayDate) {
                $overdue[] = $task['id'];
            }
            if ($deadline <= $horizon) {
                $urgent[] = $task;
            } else {
                $optional[] = $task['id'];
            }
        }

        usort($urgent, function (array $a, array $b): int {
            // Overdue work first, then earliest deadline, then stable identifier.
            return [$a['deadline'], (string) $a['id']] <=> [$b['deadline'], (string) $b['id']];
        });

        $used = 0;
        $allocations = [];
        $unallocated = [];
        $warnings = [];

        foreach ($urgent as $task) {
            $blocked = false;
            $missing = 0;
            foreach (self::split((int) $task['remaining_minutes']) as $block) {
                if (! $blocked && $used + $block <= $capacityMinutes) {
                    $used += $block;
                    $allocations[] = ['task_id' => $task['id'], 'minutes' => $block];
                } else {
                    // Blocks are not subdivided: once one fails, later blocks of the same task wait too.
                    $blocked = true;
                    $missing += $block;
                }
            }
            if ($missing > 0) {
                $unallocated[] = ['task_id' => $task['id'], 'minutes' => $missing];
                $warnings[] = sprintf(
                    'Deadline risk: task %s (due %s) has %d minutes of work that do not fit today.',
                    (string) $task['id'],
                    $task['deadline'],
                    $missing,
                );
            }
        }

        foreach ($overdue as $id) {
            $warnings[] = sprintf('Task %s is overdue; revise its deadline or continue the overdue work.', (string) $id);
        }

        return [
            'urgent_order' => array_map(static fn (array $t): int|string => $t['id'], $urgent),
            'allocations' => $allocations,
            'used_minutes' => $used,
            'remaining_minutes' => $capacityMinutes - $used,
            'unallocated' => $unallocated,
            'overdue' => $overdue,
            'optional_candidates' => $optional,
            'warnings' => $warnings,
        ];
    }

    /**
     * Split remaining work into blocks of at most 60 minutes; the final block may be shorter.
     *
     * @return list<int>
     */
    public static function split(int $remainingMinutes): array
    {
        $blocks = [];
        while ($remainingMinutes > 0) {
            $block = min(self::MAX_BLOCK_MINUTES, $remainingMinutes);
            $blocks[] = $block;
            $remainingMinutes -= $block;
        }

        return $blocks;
    }

    private function date(string $value): DateTimeImmutable
    {
        return new DateTimeImmutable($value.' 00:00:00');
    }
}
