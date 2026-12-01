<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\MasteryEstimator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class MasteryEstimatorTest extends TestCase
{
    public function test_spec_example_produces_expected_values(): void
    {
        $estimator = new MasteryEstimator();

        $first = $estimator->update(null, 40.0);
        $second = $estimator->update($first, 80.0);
        $third = $estimator->update($second, 90.0);

        $this->assertEqualsWithDelta(40.0, $first, 1e-9);
        $this->assertEqualsWithDelta(56.0, $second, 1e-9);
        $this->assertEqualsWithDelta(69.6, $third, 1e-9);
    }

    public function test_spec_demonstration_update_from_previous_mastery_45_to_59(): void
    {
        $this->assertEqualsWithDelta(59.0, (new MasteryEstimator())->update(45.0, 80.0), 1e-9);
    }

    public function test_assessments_below_five_scored_questions_are_not_valid_evidence(): void
    {
        $this->assertNull(MasteryEstimator::scoreFromAnswers(4, 4));
        $this->assertSame(80.0, MasteryEstimator::scoreFromAnswers(4, 5));
    }

    public function test_status_bands_follow_the_spec(): void
    {
        $estimator = new MasteryEstimator();

        $this->assertSame(MasteryEstimator::STATUS_UNKNOWN, $estimator->status(null));
        $this->assertSame(MasteryEstimator::STATUS_WEAK, $estimator->status(0.0));
        $this->assertSame(MasteryEstimator::STATUS_WEAK, $estimator->status(59.99));
        $this->assertSame(MasteryEstimator::STATUS_DEVELOPING, $estimator->status(60.0));
        $this->assertSame(MasteryEstimator::STATUS_MASTERED, $estimator->status(80.0));
        $this->assertSame(MasteryEstimator::STATUS_MASTERED, $estimator->status(100.0));
    }

    public function test_out_of_range_scores_and_alpha_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        (new MasteryEstimator())->update(50.0, 101.0);
    }

    public function test_invalid_alpha_is_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new MasteryEstimator(0.0);
    }
}
