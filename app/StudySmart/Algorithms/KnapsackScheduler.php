<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use InvalidArgumentException;

/**
 * Algorithm 4 — 0/1 Knapsack selection of optional study sessions.
 *
 * DP[i][t] = best total priority using the first i candidates in t minutes. Ties prefer excluding the
 * current item; candidates are processed in stable identifier order so results are reproducible.
 * Complexity: O(n·T) time and space for one window.
 */
final class KnapsackScheduler
{
    /**
     * @param  list<array{id: int|string, duration: int, priority: int}>  $candidates
     * @return array{selected: list<int|string>, total_duration: int, total_priority: int, deferred: list<int|string>}
     */
    public static function select(array $candidates, int $capacity): array
    {
        if ($capacity < 0) {
            throw new InvalidArgumentException('Capacity cannot be negative.');
        }

        $items = self::validatedSorted($candidates);
        $n = count($items);
        $dp = array_fill(0, $n + 1, array_fill(0, $capacity + 1, 0));

        for ($i = 1; $i <= $n; $i++) {
            $duration = $items[$i - 1]['duration'];
            $priority = $items[$i - 1]['priority'];
            for ($t = 0; $t <= $capacity; $t++) {
                $dp[$i][$t] = $dp[$i - 1][$t];
                if ($duration <= $t) {
                    $withItem = $priority + $dp[$i - 1][$t - $duration];
                    if ($withItem > $dp[$i][$t]) {
                        $dp[$i][$t] = $withItem; // strictly greater: ties keep the item excluded
                    }
                }
            }
        }

        // Reconstruct from DP[n][capacity].
        $selectedIndexes = [];
        $t = $capacity;
        for ($i = $n; $i >= 1; $i--) {
            if ($dp[$i][$t] !== $dp[$i - 1][$t]) {
                $selectedIndexes[] = $i - 1;
                $t -= $items[$i - 1]['duration'];
            }
        }
        sort($selectedIndexes);

        $selected = [];
        $duration = 0;
        $priority = 0;
        $chosen = array_flip($selectedIndexes);
        $deferred = [];
        foreach ($items as $index => $item) {
            if (isset($chosen[$index])) {
                $selected[] = $item['id'];
                $duration += $item['duration'];
                $priority += $item['priority'];
            } else {
                $deferred[] = $item['id'];
            }
        }

        return [
            'selected' => $selected,
            'total_duration' => $duration,
            'total_priority' => $priority,
            'deferred' => $deferred,
        ];
    }

    /**
     * Apply the single-window procedure to each contiguous window in chronological order,
     * removing selected candidates before the next window. Heuristic across windows.
     *
     * @param  list<array{id: int|string, duration: int, priority: int}>  $candidates
     * @param  list<int>  $windowCapacities  remaining minutes per window, chronological
     * @return array{per_window: list<list<int|string>>, selected: list<int|string>, total_priority: int, deferred: list<int|string>}
     */
    public static function selectAcrossWindows(array $candidates, array $windowCapacities): array
    {
        $pool = self::validatedSorted($candidates);
        $perWindow = [];
        $selectedAll = [];
        $priority = 0;

        foreach ($windowCapacities as $capacity) {
            $result = self::select($pool, (int) $capacity);
            $perWindow[] = $result['selected'];
            $selectedAll = [...$selectedAll, ...$result['selected']];
            $priority += $result['total_priority'];
            $taken = array_flip(array_map('strval', $result['selected']));
            $pool = array_values(array_filter(
                $pool,
                static fn (array $item): bool => ! isset($taken[(string) $item['id']]),
            ));
        }

        return [
            'per_window' => $perWindow,
            'selected' => $selectedAll,
            'total_priority' => $priority,
            'deferred' => array_map(static fn (array $item): int|string => $item['id'], $pool),
        ];
    }

    /**
     * @param  list<array{id: int|string, duration: int, priority: int}>  $candidates
     * @return list<array{id: int|string, duration: int, priority: int}>
     */
    private static function validatedSorted(array $candidates): array
    {
        $seen = [];
        foreach ($candidates as $candidate) {
            if (! is_int($candidate['duration']) || $candidate['duration'] <= 0) {
                throw new InvalidArgumentException('Candidate durations must be positive integer minutes.');
            }
            if (! is_int($candidate['priority']) || $candidate['priority'] < 0) {
                throw new InvalidArgumentException('Candidate priorities must be non-negative integers.');
            }
            $key = (string) $candidate['id'];
            if (isset($seen[$key])) {
                throw new InvalidArgumentException("Duplicate candidate id {$key}.");
            }
            $seen[$key] = true;
        }

        usort($candidates, static fn (array $a, array $b): int => strnatcmp((string) $a['id'], (string) $b['id']));

        return $candidates;
    }
}
