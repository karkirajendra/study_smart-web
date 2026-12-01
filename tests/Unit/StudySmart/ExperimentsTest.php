<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\Services\StudySmart\Evaluation\Experiments;
use PHPUnit\Framework\TestCase;

class ExperimentsTest extends TestCase
{
    public function test_dp_matches_brute_force_and_results_are_reproducible(): void
    {
        $experiments = new Experiments();
        $first = $experiments->masteryPredictors(7, 5, 10);
        $second = $experiments->masteryPredictors(7, 5, 10);
        $this->assertSame($first, $second, 'same seed, same results');

        $knapsack = $experiments->knapsackVsGreedy(11, 40);
        $this->assertSame(40, $knapsack['dp_matches_brute_force']);
        $this->assertLessThanOrEqual(100.0, $knapsack['greedy_mean_percent_of_optimum']);
    }

    public function test_retrieval_reports_both_methods_on_a_small_corpus(): void
    {
        $result = (new Experiments())->retrieval(5, 12, 3, 5);

        $this->assertSame(15, $result['queries']);
        $this->assertArrayHasKey('tfidf_cosine', $result['precision_at_5']);
        $this->assertGreaterThanOrEqual(0.0, $result['precision_at_5']['keyword_overlap']);
    }
}
