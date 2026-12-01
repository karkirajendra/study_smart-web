<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Evaluation;

use App\StudySmart\Algorithms\DeadlineScheduler;
use App\StudySmart\Algorithms\KnapsackScheduler;
use App\StudySmart\Algorithms\MasteryEstimator;
use App\StudySmart\Algorithms\TfIdfRanker;
use Carbon\CarbonImmutable;

/**
 * Spec §13.2 experiments on synthetic data. Every run is deterministic for a given seed.
 * Results are reported as measured, including where a baseline does as well or better.
 * Synthetic data can show that the software behaves as specified; it cannot show learning gains.
 */
final class Experiments
{
    /** @return array<string, mixed> */
    public function knapsackVsGreedy(int $seed, int $instances = 600): array
    {
        mt_srand($seed);
        $dpMismatches = 0;
        $greedyBelow = 0;
        $ratios = [];

        for ($i = 0; $i < $instances; $i++) {
            $candidates = $this->candidates(mt_rand(5, 12));
            $capacity = mt_rand(60, 240);
            $optimum = $this->bruteForce($candidates, $capacity);
            if (KnapsackScheduler::select($candidates, $capacity)['total_priority'] !== $optimum) {
                $dpMismatches++;
            }
            $greedy = $this->greedy($candidates, $capacity);
            if ($greedy < $optimum) {
                $greedyBelow++;
            }
            $ratios[] = $optimum > 0 ? $greedy / $optimum : 1.0;
        }

        // Timing on large instances (100 candidates, 1440 minutes), averaged over repeats.
        $large = $this->candidates(100);
        $dpStart = hrtime(true);
        for ($r = 0; $r < 5; $r++) {
            KnapsackScheduler::select($large, 1440);
        }
        $dpMs = (hrtime(true) - $dpStart) / 5e6;
        $gStart = hrtime(true);
        for ($r = 0; $r < 50; $r++) {
            $this->greedy($large, 1440);
        }
        $greedyMs = (hrtime(true) - $gStart) / 50e6;

        return [
            'instances' => $instances,
            'dp_matches_brute_force' => $instances - $dpMismatches,
            'greedy_below_optimum_percent' => round(100 * $greedyBelow / $instances, 1),
            'greedy_mean_percent_of_optimum' => round(100 * array_sum($ratios) / count($ratios), 2),
            'large_instance_ms' => ['dp' => round($dpMs, 3), 'greedy' => round($greedyMs, 4)],
        ];
    }

    /** @return array<string, mixed> */
    public function edfVsFifo(int $seed, int $profiles = 30, int $horizonDays = 2): array
    {
        mt_srand($seed);
        $base = CarbonImmutable::parse('2026-12-01');
        $totals = ['edf' => ['missed_tasks' => 0, 'late_minutes' => 0], 'fifo' => ['missed_tasks' => 0, 'late_minutes' => 0], 'edf_fill' => ['missed_tasks' => 0, 'late_minutes' => 0]];
        $taskCount = 0;

        for ($p = 0; $p < $profiles; $p++) {
            $tasks = [];
            for ($t = 0; $t < 8; $t++) {
                $tasks[] = ['id' => 't'.$t, 'day' => mt_rand(0, 6), 'remaining' => mt_rand(30, 180)];
            }
            $taskCount += count($tasks);
            $capacity = mt_rand(90, 150);
            foreach (['edf', 'fifo', 'edf_fill'] as $strategy) {
                $result = $this->simulateWeek($tasks, $capacity, $strategy, $base, $horizonDays);
                $totals[$strategy]['missed_tasks'] += $result['missed_tasks'];
                $totals[$strategy]['late_minutes'] += $result['late_minutes'];
            }
        }

        return [
            'profiles' => $profiles,
            'tasks' => $taskCount,
            'edf' => $totals['edf'],
            'fifo' => $totals['fifo'],
            // Not in the spec: EDF, then spare minutes go to the earliest-deadline work that is not urgent yet.
            'edf_fill' => $totals['edf_fill'],
        ];
    }

    /**
     * Horizon sweep (spec §6 leaves the urgency horizon as a parameter).
     * The horizon is chosen on a tuning seed, then reported on a separate held-out seed, so the chosen value
     * is never scored on the data it was picked from.
     *
     * @param  list<int>  $horizons
     * @return array<string, mixed>
     */
    public function edfHorizonSweep(int $tuningSeed, int $testSeed, array $horizons = [1, 2, 3, 5, 7], int $profiles = 200): array
    {
        $tuning = [];
        foreach ($horizons as $h) {
            $tuning[$h] = $this->edfVsFifo($tuningSeed, $profiles, $h)['edf']['missed_tasks'];
        }
        $chosen = min(array_keys($tuning)); // smallest horizon wins ties
        foreach ($tuning as $h => $missed) {
            if ($missed < $tuning[$chosen]) {
                $chosen = $h;
            }
        }

        $heldOut = [];
        foreach (array_unique([2, $chosen]) as $h) {
            $heldOut[$h] = $this->edfVsFifo($testSeed, $profiles, $h);
        }
        $fifo = $heldOut[array_key_first($heldOut)]['fifo'];

        return [
            'tuning_missed_by_horizon' => $tuning,
            'chosen_horizon' => $chosen,
            'default_horizon' => 2,
            'held_out' => [
                'default_edf' => $heldOut[2]['edf'],
                'chosen_edf' => $heldOut[$chosen]['edf'],
                'fifo' => $fifo,
                'tasks' => $heldOut[2]['tasks'],
                'profiles' => $profiles,
            ],
        ];
    }

    /** @return array<string, mixed> */
    public function masteryPredictors(int $seed, int $students = 30, int $quizzes = 20): array
    {
        mt_srand($seed);
        $errors = ['ewma' => [], 'cumulative_mean' => [], 'last_score' => []];
        $estimator = new MasteryEstimator();

        for ($s = 0; $s < $students; $s++) {
            $ability = (float) mt_rand(30, 80);
            $observed = [];
            for ($q = 0; $q < $quizzes; $q++) {
                $ability = max(0.0, min(100.0, $ability + mt_rand(-3, 3)));
                $observed[] = max(0.0, min(100.0, $ability + $this->noise(10.0)));
            }
            // Predict each score from the scores before it, starting once there is some history.
            for ($t = 3; $t < $quizzes; $t++) {
                $history = array_slice($observed, 0, $t);
                $ewma = null;
                foreach ($history as $score) {
                    $ewma = $estimator->update($ewma, $score);
                }
                $errors['ewma'][] = abs($ewma - $observed[$t]);
                $errors['cumulative_mean'][] = abs(array_sum($history) / count($history) - $observed[$t]);
                $errors['last_score'][] = abs($history[$t - 1] - $observed[$t]);
            }
        }

        return [
            'students' => $students,
            'predictions' => count($errors['ewma']),
            'mae' => array_map(fn (array $e) => round(array_sum($e) / count($e), 2), $errors),
        ];
    }

    /** @return array<string, mixed> */
    public function retrieval(int $seed, int $resources = 60, int $topics = 6, int $k = 5): array
    {
        mt_srand($seed);
        $generic = array_map(fn (int $i) => "common{$i}", range(0, 29));
        $resourceRows = [];
        for ($r = 0; $r < $resources; $r++) {
            $topic = $r % $topics;
            $tokens = [];
            foreach (array_rand(array_flip(range(0, 9)), mt_rand(3, 6)) as $k2) {
                $tokens[] = "topic{$topic}term{$k2}";
            }
            for ($g = 0; $g < 4; $g++) {
                $tokens[] = $generic[mt_rand(0, 29)];
            }
            $other = ($topic + 1) % $topics;
            $tokens[] = "topic{$other}term".mt_rand(0, 9);
            $resourceRows[] = ['id' => $r + 1, 'topic' => $topic, 'title' => 'Resource '.($r + 1), 'description' => '', 'tags' => implode(' ', $tokens), 'type' => 'notes'];
        }

        $precision = ['keyword_overlap' => [], 'tfidf_cosine' => []];
        $covered = ['keyword_overlap' => 0, 'tfidf_cosine' => 0];
        $queries = 0;
        for ($t = 0; $t < $topics; $t++) {
            for ($q = 0; $q < 5; $q++) {
                $queries++;
                $queryTokens = [];
                foreach (array_rand(array_flip(range(0, 9)), 3) as $k2) {
                    $queryTokens[] = "topic{$t}term{$k2}";
                }
                $queryTokens[] = $generic[mt_rand(0, 29)];
                $queryTokens[] = $generic[mt_rand(0, 29)];
                $queryText = implode(' ', $queryTokens);
                $relevant = array_values(array_map(fn ($row) => $row['id'], array_filter($resourceRows, fn ($row) => $row['topic'] === $t)));

                $keyword = $this->keywordTopK($queryTokens, $resourceRows, $k);
                $tfidf = array_map(fn ($row) => $row['resource']['id'], TfIdfRanker::rank($queryText, array_map(fn ($row) => [
                    'id' => $row['id'], 'title' => $row['title'], 'description' => '', 'tags' => $row['tags'], 'type' => 'notes',
                ], $resourceRows), $k)['results']);

                foreach (['keyword_overlap' => $keyword, 'tfidf_cosine' => $tfidf] as $method => $ids) {
                    $hits = count(array_intersect($ids, $relevant));
                    $precision[$method][] = $hits / $k; // empty slots count as not relevant
                    if ($ids !== []) {
                        $covered[$method]++;
                    }
                }
            }
        }

        return [
            'queries' => $queries,
            'resources' => $resources,
            'precision_at_5' => [
                'keyword_overlap' => round(array_sum($precision['keyword_overlap']) / $queries, 3),
                'tfidf_cosine' => round(array_sum($precision['tfidf_cosine']) / $queries, 3),
            ],
            'coverage' => [
                'keyword_overlap' => round(100 * $covered['keyword_overlap'] / $queries, 1),
                'tfidf_cosine' => round(100 * $covered['tfidf_cosine'] / $queries, 1),
            ],
        ];
    }

    /** @return list<array{id: string, duration: int, priority: int}> */
    private function candidates(int $n): array
    {
        $items = [];
        for ($j = 0; $j < $n; $j++) {
            $items[] = ['id' => sprintf('c%03d', $j), 'duration' => mt_rand(10, 60), 'priority' => mt_rand(10, 100)];
        }

        return $items;
    }

    /** @param  list<array{id: string, duration: int, priority: int}>  $items */
    private function bruteForce(array $items, int $capacity): int
    {
        $n = count($items);
        $best = 0;
        for ($mask = 0; $mask < (1 << $n); $mask++) {
            $d = 0;
            $p = 0;
            for ($i = 0; $i < $n; $i++) {
                if ($mask & (1 << $i)) {
                    $d += $items[$i]['duration'];
                    $p += $items[$i]['priority'];
                }
            }
            if ($d <= $capacity && $p > $best) {
                $best = $p;
            }
        }

        return $best;
    }

    /** Greedy by priority per minute (the spec's baseline). */
    private function greedy(array $items, int $capacity): int
    {
        usort($items, fn ($a, $b) => [$b['priority'] / $b['duration'], $a['id']] <=> [$a['priority'] / $a['duration'], $b['id']]);
        $total = 0;
        foreach ($items as $item) {
            if ($item['duration'] <= $capacity) {
                $capacity -= $item['duration'];
                $total += $item['priority'];
            }
        }

        return $total;
    }

    /** @param  list<array{id: string, day: int, remaining: int}>  $tasks */
    private function simulateWeek(array $tasks, int $capacity, string $strategy, CarbonImmutable $base, int $horizonDays = 2): array
    {
        $remaining = [];
        foreach ($tasks as $t) {
            $remaining[$t['id']] = $t['remaining'];
        }
        $missed = [];
        $lateMinutes = 0;

        for ($day = 0; $day < 7; $day++) {
            $today = $base->addDays($day);
            $open = array_values(array_filter($tasks, fn ($t) => $remaining[$t['id']] > 0));

            if ($strategy === 'edf' || $strategy === 'edf_fill') {
                $plan = (new DeadlineScheduler($horizonDays))->plan(array_map(fn ($t) => [
                    'id' => $t['id'], 'deadline' => $base->addDays($t['day'])->toDateString(), 'remaining_minutes' => $remaining[$t['id']],
                ], $open), $today->toDateString(), $capacity);
                foreach ($plan['allocations'] as $allocation) {
                    $remaining[$allocation['task_id']] -= $allocation['minutes'];
                }
                if ($strategy === 'edf_fill') {
                    $spare = $capacity - $plan['used_minutes'];
                    $rest = array_values(array_filter($open, fn ($t) => $remaining[$t['id']] > 0));
                    usort($rest, fn ($a, $b) => [$a['day'], $a['id']] <=> [$b['day'], $b['id']]);
                    foreach ($rest as $t) {
                        foreach (DeadlineScheduler::split($remaining[$t['id']]) as $block) {
                            if ($block <= $spare) {
                                $spare -= $block;
                                $remaining[$t['id']] -= $block;
                            } else {
                                break;
                            }
                        }
                    }
                }
            } else {
                // First in, first out: creation order, same 60-minute block rule, no urgency horizon.
                $left = $capacity;
                foreach ($open as $t) {
                    $blocked = false;
                    foreach (DeadlineScheduler::split($remaining[$t['id']]) as $block) {
                        if (! $blocked && $block <= $left) {
                            $left -= $block;
                            $remaining[$t['id']] -= $block;
                        } else {
                            $blocked = true;
                        }
                    }
                }
            }

            foreach ($tasks as $t) {
                if ($t['day'] === $day && $remaining[$t['id']] > 0) {
                    $missed[$t['id']] = true;
                    $lateMinutes += $remaining[$t['id']];
                }
            }
        }

        return ['missed_tasks' => count($missed), 'late_minutes' => $lateMinutes];
    }

    /** @param  list<string>  $queryTokens  @param  list<array<string, mixed>>  $rows */
    private function keywordTopK(array $queryTokens, array $rows, int $k): array
    {
        $scored = [];
        foreach ($rows as $row) {
            $overlap = count(array_intersect($queryTokens, explode(' ', $row['tags'])));
            if ($overlap > 0) {
                $scored[] = ['id' => $row['id'], 'score' => $overlap];
            }
        }
        usort($scored, fn ($a, $b) => [$b['score'], $a['id']] <=> [$a['score'], $b['id']]);

        return array_map(fn ($row) => $row['id'], array_slice($scored, 0, $k));
    }

    private function noise(float $sd): float
    {
        // Approximately normal: sum of 12 uniforms minus 6.
        $sum = 0.0;
        for ($i = 0; $i < 12; $i++) {
            $sum += mt_rand() / mt_getrandmax();
        }

        return ($sum - 6.0) * $sd;
    }
}
