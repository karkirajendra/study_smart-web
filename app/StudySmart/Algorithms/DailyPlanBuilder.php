<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use InvalidArgumentException;

/**
 * Integrated daily generation (spec 10.1), as a pure function of its inputs so it can be tested without a database.
 *
 * Order: urgent work (EDF) → flashcard revision reserve (≤ 25% of remaining time) → fixed items are placed left-aligned
 * in each availability window → 0/1 Knapsack over the leftover tail of each window, in chronological order.
 */
final class DailyPlanBuilder
{
    public function __construct(
        private readonly float $revisionShare = 0.25,
        private readonly int $minutesPerCard = 2,
    ) {
    }

    /**
     * @param  array{
     *     today: string,
     *     windows: list<array{start: int, end: int}>,
     *     tasks?: list<array{id: int|string, title?: string, deadline: string, remaining_minutes: int}>,
     *     due_cards?: int,
     *     candidates?: list<array{id: int|string, title: string, duration: int, priority: int, order?: int, reason?: string, type?: string}>,
     *     locked?: list<array{id: int|string, title: string, unmet: list<string>}>
     * }  $input
     * @return array<string, mixed>
     */
    public function build(array $input): array
    {
        $windows = $this->normalizeWindows($input['windows'] ?? []);
        $capacity = array_sum(array_map(static fn (array $w): int => $w['end'] - $w['start'], $windows));
        $today = $input['today'];
        $tasks = $input['tasks'] ?? [];
        $titles = [];
        foreach ($tasks as $task) {
            $titles[(string) $task['id']] = $task['title'] ?? 'Task '.$task['id'];
        }

        $edf = (new DeadlineScheduler())->plan($tasks, $today, $capacity);
        $remaining = $edf['remaining_minutes'];

        // Revision reserve: at most floor(share × remaining); at least one card when cards are due and ≥ 2 min remain.
        $dueCards = max(0, (int) ($input['due_cards'] ?? 0));
        $revisionLimit = (int) floor($this->revisionShare * $remaining);
        $cards = min($dueCards, intdiv($revisionLimit, $this->minutesPerCard));
        if ($cards === 0 && $dueCards > 0 && $remaining >= $this->minutesPerCard) {
            $cards = 1;
        }
        $reviewMinutes = $cards * $this->minutesPerCard;

        $fixed = [];
        foreach ($edf['allocations'] as $allocation) {
            $ref = (string) $allocation['task_id'];
            $fixed[] = [
                'type' => 'task',
                'ref_id' => $allocation['task_id'],
                'title' => $titles[$ref],
                'minutes' => $allocation['minutes'],
                'priority' => null,
                'reason' => $this->urgentReason($tasks, $allocation['task_id'], $today),
            ];
        }
        if ($reviewMinutes > 0) {
            $fixed[] = [
                'type' => 'review',
                'ref_id' => null,
                'title' => "Flashcard review ({$cards} cards)",
                'minutes' => $reviewMinutes,
                'priority' => null,
                'reason' => "{$dueCards} cards due; revision reserve {$reviewMinutes} of {$revisionLimit} allowed minutes",
            ];
        }

        [$segments, $placedFixed, $unplaced] = $this->placeFixed($windows, $fixed);

        // Optional study sessions use the leftover tail of each window.
        $candidates = $input['candidates'] ?? [];
        $leftovers = array_map(static fn (array $s): int => $s['end'] - $s['cursor'], $segments);
        $optimised = KnapsackScheduler::selectAcrossWindows(
            array_map(static fn (array $c): array => [
                'id' => $c['id'], 'duration' => $c['duration'], 'priority' => $c['priority'],
            ], $candidates),
            $leftovers,
        );

        $byId = [];
        foreach ($candidates as $candidate) {
            $byId[(string) $candidate['id']] = $candidate;
        }

        $placedOptional = [];
        $chosenIds = [];
        foreach ($optimised['per_window'] as $index => $ids) {
            $chosen = array_map(static fn ($id) => $byId[(string) $id], $ids);
            usort($chosen, static fn (array $a, array $b): int => [$a['order'] ?? PHP_INT_MAX, (string) $a['id']]
                <=> [$b['order'] ?? PHP_INT_MAX, (string) $b['id']]);
            foreach ($chosen as $candidate) {
                $start = $segments[$index]['cursor'];
                $placedOptional[] = [
                    'type' => $candidate['type'] ?? 'learning',
                    'ref_id' => $candidate['id'],
                    'title' => $candidate['title'],
                    'minutes' => $candidate['duration'],
                    'priority' => $candidate['priority'],
                    'components' => $candidate['components'] ?? null,
                    'reason' => $candidate['reason'] ?? 'Selected by priority optimisation within remaining time.',
                    'start' => $start,
                    'end' => $start + $candidate['duration'],
                ];
                $segments[$index]['cursor'] += $candidate['duration'];
                $chosenIds[(string) $candidate['id']] = true;
            }
        }

        $items = [];
        foreach ($placedFixed as $item) {
            $items[] = $item;
        }
        foreach ($placedOptional as $item) {
            $items[] = $item;
        }
        usort($items, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        $deferred = [];
        foreach ($candidates as $candidate) {
            if (! isset($chosenIds[(string) $candidate['id']])) {
                $deferred[] = [
                    'ref_id' => $candidate['id'],
                    'title' => $candidate['title'],
                    'reason' => $capacity === 0
                        ? 'No study time is set for this day.'
                        : 'Insufficient time after urgent work and the revision reserve, or the window is too fragmented.',
                ];
            }
        }
        foreach ($input['locked'] ?? [] as $locked) {
            $deferred[] = [
                'ref_id' => $locked['id'],
                'title' => $locked['title'],
                'reason' => 'Locked: prerequisites not mastered ('.implode(', ', array_map('strval', $locked['unmet'])).').',
            ];
        }

        $warnings = $edf['warnings'];
        foreach ($unplaced as $item) {
            $warnings[] = "Urgent work '{$item['title']}' ({$item['minutes']} min) could not be placed in any window.";
        }
        if ($capacity === 0) {
            $warnings[] = 'No availability today: the plan is empty; due tasks are preserved.';
        }

        $plannedMinutes = array_sum(array_column($items, 'minutes'));

        return [
            'capacity_minutes' => $capacity,
            'planned_minutes' => $plannedMinutes,
            'idle_minutes' => $capacity - $plannedMinutes,
            'urgent_minutes' => $edf['used_minutes'],
            'review_minutes' => $reviewMinutes,
            'cards_planned' => $cards,
            'cards_backlog' => $dueCards - $cards,
            'optional_minutes' => array_sum(array_column($placedOptional, 'minutes')),
            'items' => $items,
            'deferred' => $deferred,
            'warnings' => $warnings,
        ];
    }

    /**
     * @param  list<array{start: int, end: int}>  $windows
     * @return list<array{start: int, end: int}>
     */
    private function normalizeWindows(array $windows): array
    {
        $normalized = [];
        foreach ($windows as $window) {
            $start = (int) $window['start'];
            $end = (int) $window['end'];
            if ($start < 0 || $end > 1440 || $end <= $start) {
                throw new InvalidArgumentException('Availability windows must lie within the day and end after they start.');
            }
            $normalized[] = ['start' => $start, 'end' => $end];
        }
        usort($normalized, static fn (array $a, array $b): int => $a['start'] <=> $b['start']);
        for ($i = 1; $i < count($normalized); $i++) {
            if ($normalized[$i]['start'] < $normalized[$i - 1]['end']) {
                throw new InvalidArgumentException('Availability windows must not overlap.');
            }
        }

        return $normalized;
    }

    /**
     * Left-align fixed items into the first window that still has room. Items that fit nowhere are returned unplaced.
     *
     * @param  list<array{start: int, end: int}>  $windows
     * @param  list<array<string, mixed>>  $fixed
     * @return array{0: list<array{start: int, end: int, cursor: int}>, 1: list<array<string, mixed>>, 2: list<array<string, mixed>>}
     */
    private function placeFixed(array $windows, array $fixed): array
    {
        $segments = array_map(static fn (array $w): array => ['start' => $w['start'], 'end' => $w['end'], 'cursor' => $w['start']], $windows);
        $placed = [];
        $unplaced = [];

        foreach ($fixed as $item) {
            $done = false;
            foreach ($segments as $index => $segment) {
                if ($segment['end'] - $segment['cursor'] >= $item['minutes']) {
                    $item['start'] = $segment['cursor'];
                    $item['end'] = $segment['cursor'] + $item['minutes'];
                    $segments[$index]['cursor'] += $item['minutes'];
                    $placed[] = $item;
                    $done = true;
                    break;
                }
            }
            if (! $done) {
                $unplaced[] = $item;
            }
        }

        return [$segments, $placed, $unplaced];
    }

    /** @param  list<array<string, mixed>>  $tasks */
    private function urgentReason(array $tasks, int|string $taskId, string $today): string
    {
        foreach ($tasks as $task) {
            if ((string) $task['id'] === (string) $taskId) {
                $days = (int) ((strtotime($task['deadline']) - strtotime($today)) / 86400);

                return $days < 0
                    ? "Overdue by ".abs($days)." day(s); earliest deadline first."
                    : ($days === 0 ? 'Due today; earliest deadline first.' : "Due in {$days} day(s); earliest deadline first.");
            }
        }

        return 'Urgent deadline work.';
    }
}
