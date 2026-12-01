<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use DateTimeImmutable;

/**
 * Algorithm 4 inputs — weighted priority P = 0.40W + 0.30U + 0.20I + 0.10R (components in [0, 100]).
 * Weights are initial project defaults and must be versioned and evaluated, not presented as validated.
 */
final class StudyPriority
{
    /** @var array{weakness: float, urgency: float, importance: float, revision: float} */
    public const WEIGHTS = ['weakness' => 0.40, 'urgency' => 0.30, 'importance' => 0.20, 'revision' => 0.10];

    public static function weakness(?float $mastery): float
    {
        return $mastery === null ? 50.0 : 100.0 - $mastery; // unknown uses 50 provisionally
    }

    public static function urgency(?string $deadline, string $today): float
    {
        if ($deadline === null) {
            return 0.0;
        }
        // Signed days from today to the deadline: negative means overdue.
        $days = (int) (new DateTimeImmutable($today))->diff(new DateTimeImmutable($deadline))->format('%r%a');
        if ($days <= 0) {
            return 100.0;
        }

        return max(0.0, 100.0 - 10.0 * $days);
    }

    public static function importance(?int $rating): float
    {
        return (float) ($rating ?? 50);
    }

    public static function revision(int $introducedCards, int $dueCards): float
    {
        return $introducedCards === 0 ? 0.0 : 100.0 * $dueCards / $introducedCards;
    }

    /**
     * @return array{priority: int, components: array{weakness: float, urgency: float, importance: float, revision: float}}
     */
    public static function score(float $weakness, float $urgency, float $importance, float $revision): array
    {
        $raw = self::WEIGHTS['weakness'] * $weakness
            + self::WEIGHTS['urgency'] * $urgency
            + self::WEIGHTS['importance'] * $importance
            + self::WEIGHTS['revision'] * $revision;

        return [
            'priority' => (int) round($raw),
            'components' => [
                'weakness' => $weakness,
                'urgency' => $urgency,
                'importance' => $importance,
                'revision' => $revision,
            ],
        ];
    }
}
