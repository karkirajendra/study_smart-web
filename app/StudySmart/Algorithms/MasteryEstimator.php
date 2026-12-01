<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use InvalidArgumentException;

/**
 * Algorithm 2 — Adaptive topic mastery estimation (EWMA).
 *
 * M_new = alpha × S + (1 − alpha) × M_old; the first valid assessment initialises M = S.
 * Alpha and thresholds are configurable assumptions, not validated educational cut-offs.
 */
final class MasteryEstimator
{
    public const STATUS_UNKNOWN = 'unknown';

    public const STATUS_WEAK = 'weak';

    public const STATUS_DEVELOPING = 'developing';

    public const STATUS_MASTERED = 'mastered';

    /**
     * Minimum scored questions for a topic within one assessment to count as a valid mastery update (spec 3.1).
     */
    public const MIN_SCORED_QUESTIONS = 5;

    public function __construct(
        private readonly float $alpha = 0.40,
        private readonly float $masteredThreshold = 80.0,
        private readonly float $developingThreshold = 60.0,
    ) {
        if ($alpha <= 0.0 || $alpha > 1.0) {
            throw new InvalidArgumentException('Smoothing parameter alpha must be in (0, 1].');
        }
    }

    /**
     * Score = 100 × correct / scored. Returns null (no valid evidence) below the minimum question count.
     */
    public static function scoreFromAnswers(int $correct, int $scored): ?float
    {
        if ($scored < self::MIN_SCORED_QUESTIONS) {
            return null;
        }
        if ($correct < 0 || $correct > $scored) {
            throw new InvalidArgumentException('Correct answers must be between 0 and the scored question count.');
        }

        return 100.0 * $correct / $scored;
    }

    /**
     * Updated mastery after one valid assessment score S (0–100). Full precision is kept; round only for display.
     */
    public function update(?float $previousMastery, float $score): float
    {
        if ($score < 0.0 || $score > 100.0) {
            throw new InvalidArgumentException('Assessment score must be within 0–100.');
        }
        if ($previousMastery === null) {
            return $score;
        }

        return $this->alpha * $score + (1.0 - $this->alpha) * $previousMastery;
    }

    public function status(?float $mastery): string
    {
        if ($mastery === null) {
            return self::STATUS_UNKNOWN;
        }
        if ($mastery >= $this->masteredThreshold) {
            return self::STATUS_MASTERED;
        }

        return $mastery >= $this->developingThreshold ? self::STATUS_DEVELOPING : self::STATUS_WEAK;
    }

    public function isMastered(?float $mastery): bool
    {
        return $this->status($mastery) === self::STATUS_MASTERED;
    }
}
