<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use DateTimeImmutable;
use InvalidArgumentException;

/**
 * Algorithm 5 — Adaptive spaced repetition (SuperMemo SM-2, project variant).
 *
 * Project recurrence: EF' = max(1.3, EF + 0.1 − (5−q)(0.08 + (5−q)·0.02)).
 * q < 3 resets repetitions and schedules I = 1 day. q ≥ 3 increments repetitions:
 * n=1 → I=1, n=2 → I=6, otherwise I = ceil(previous I × EF'). Next review = review date + I days.
 */
final class Sm2Scheduler
{
    public const DEFAULT_EASE = 2.5;

    public const MIN_EASE = 1.3;

    /**
     * @param  array{ease_factor: float, repetitions: int, interval_days: int}  $state
     * @return array{ease_factor: float, repetitions: int, interval_days: int, next_review_date: string}
     */
    public static function review(array $state, int $quality, string $reviewDate): array
    {
        if ($quality < 0 || $quality > 5) {
            throw new InvalidArgumentException('Recall quality must be an integer from 0 to 5.');
        }

        $ease = (float) ($state['ease_factor'] ?? self::DEFAULT_EASE);
        $repetitions = (int) ($state['repetitions'] ?? 0);
        $previousInterval = (int) ($state['interval_days'] ?? 0);

        $newEase = max(self::MIN_EASE, $ease + 0.1 - (5 - $quality) * (0.08 + (5 - $quality) * 0.02));
        // Round away floating-point drift (e.g. 6 × 2.8 must not become 16.800000000001 and ceil to 17 by accident).
        $newEase = round($newEase, 6);

        if ($quality < 3) {
            $repetitions = 0;
            $interval = 1;
        } else {
            $repetitions++;
            $interval = match (true) {
                $repetitions === 1 => 1,
                $repetitions === 2 => 6,
                default => (int) ceil(round($previousInterval * $newEase, 9)),
            };
        }

        $next = (new DateTimeImmutable($reviewDate.' 00:00:00'))->modify("+{$interval} days");

        return [
            'ease_factor' => $newEase,
            'repetitions' => $repetitions,
            'interval_days' => $interval,
            'next_review_date' => $next->format('Y-m-d'),
        ];
    }

    /**
     * Due cards are those whose next review date is on or before the planning date.
     * Ordered by due date, then lower ease factor, then stable identifier.
     *
     * @param  list<array{id: int|string, next_review_date: string, ease_factor: float}>  $cards
     * @return list<array{id: int|string, next_review_date: string, ease_factor: float}>
     */
    public static function dueCards(array $cards, string $planningDate): array
    {
        $due = array_values(array_filter(
            $cards,
            static fn (array $card): bool => $card['next_review_date'] <= $planningDate,
        ));

        usort($due, static fn (array $a, array $b): int => [$a['next_review_date'], $a['ease_factor'], (string) $a['id']]
            <=> [$b['next_review_date'], $b['ease_factor'], (string) $b['id']]);

        return $due;
    }
}
