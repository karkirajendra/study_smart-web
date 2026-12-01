<?php

declare(strict_types=1);

namespace App\Console\Commands\StudySmart;

use App\Services\StudySmart\Evaluation\Experiments;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

/**
 * Runs the spec §13.2 experiments and writes a dated report to storage/app/evaluation.
 */
class EvaluateStudySmart extends Command
{
    protected $signature = 'studysmart:evaluate {--seed=20261201 : Random seed, so the report can be reproduced}';

    protected $description = 'Run the StudySmart evaluation against baselines on synthetic data and write a report.';

    public function handle(Experiments $experiments): int
    {
        $seed = (int) $this->option('seed');
        $this->info("Running experiments (seed {$seed})...");

        $results = [
            'knapsack' => $experiments->knapsackVsGreedy($seed),
            'deadlines' => $experiments->edfVsFifo($seed + 1),
            'mastery' => $experiments->masteryPredictors($seed + 2),
            'retrieval' => $experiments->retrieval($seed + 3),
            'horizon' => $experiments->edfHorizonSweep($seed + 10, $seed + 20),
        ];

        $stamp = now()->format('Ymd-His');
        $path = storage_path('app/evaluation/evaluation-'.$stamp.'.md');
        File::ensureDirectoryExists(dirname($path));
        File::put($path, $this->markdown($results, $seed));
        File::put(storage_path('app/evaluation/evaluation-'.$stamp.'.json'), json_encode($results, JSON_PRETTY_PRINT));

        $this->line(json_encode($results, JSON_PRETTY_PRINT));
        $this->info("Report written to {$path}");

        return self::SUCCESS;
    }

    /** @param  array<string, array<string, mixed>>  $r */
    private function markdown(array $r, int $seed): string
    {
        $k = $r['knapsack'];
        $d = $r['deadlines'];
        $m = $r['mastery'];
        $t = $r['retrieval'];
        $h = $r['horizon'];
        $tune = collect($h['tuning_missed_by_horizon'])->map(fn ($v, $k) => "| {$k} days | {$v} |")->implode("\n");

        return <<<MD
# StudySmart evaluation report

Generated {$this->stamp()} · seed {$seed} · synthetic data only.

These results show how the software behaves against simple baselines. They do not show improvements in learning.
Every measured result is reported, including those where a baseline does as well or better.

## 1. Knapsack (Algorithm 4) against greedy priority-per-minute

| Measure | Result |
|---|---|
| Instances (brute-force checked, 5–12 candidates) | {$k['instances']} |
| DP optimum equals brute force | {$k['dp_matches_brute_force']} of {$k['instances']} |
| Greedy finds less than the optimum | {$k['greedy_below_optimum_percent']}% of instances |
| Greedy mean share of the optimum | {$k['greedy_mean_percent_of_optimum']}% |
| Large instance (100 candidates, 1440 min), mean ms: DP / greedy | {$k['large_instance_ms']['dp']} / {$k['large_instance_ms']['greedy']} |

## 2. Deadline ordering (Algorithm 3) against first-in, first-out

| Measure | EDF | FIFO |
|---|---|---|
| Tasks past their deadline with work left | {$d['edf']['missed_tasks']} | {$d['fifo']['missed_tasks']} |
| Minutes left after the deadline | {$d['edf']['late_minutes']} | {$d['fifo']['late_minutes']} |

Variant, not in the spec: EDF with spare time filled by the earliest-deadline work: {$d['edf_fill']['missed_tasks']} tasks missed, {$d['edf_fill']['late_minutes']} minutes late.

Profiles: {$d['profiles']} · tasks: {$d['tasks']}. FIFO uses the same 60-minute block rule without the urgency horizon.

## 2b. Urgency horizon for EDF (held-out test)

The horizon was chosen on tuning profiles (seed {$seed}+10) and reported on separate profiles (seed {$seed}+20).

| Horizon (days) | Tasks missed on tuning profiles |
|---|---|
{$tune}

Chosen horizon: **{$h['chosen_horizon']} days** (default is {$h['default_horizon']}).

| Held-out measure | EDF, default (2 days) | EDF, chosen ({$h['chosen_horizon']} days) | FIFO |
|---|---|---|---|
| Tasks past their deadline with work left | {$h['held_out']['default_edf']['missed_tasks']} | {$h['held_out']['chosen_edf']['missed_tasks']} | {$h['held_out']['fifo']['missed_tasks']} |
| Minutes left after the deadline | {$h['held_out']['default_edf']['late_minutes']} | {$h['held_out']['chosen_edf']['late_minutes']} | {$h['held_out']['fifo']['late_minutes']} |

Held-out profiles: {$h['held_out']['profiles']} · tasks: {$h['held_out']['tasks']}.

## 3. Mastery prediction (Algorithm 2): mean absolute error, next quiz score

| Predictor | MAE (points) |
|---|---|
| EWMA, α = 0.40 (the project's estimator) | {$m['mae']['ewma']} |
| Cumulative mean | {$m['mae']['cumulative_mean']} |
| Last score | {$m['mae']['last_score']} |

Students: {$m['students']} · predictions: {$m['predictions']}. Ability drifts slowly and quiz scores have noise (SD 10).

## 4. Resource retrieval (Algorithm 6): precision at 5

| Method | Precision@5 | Queries with any result |
|---|---|---|
| Keyword overlap (baseline) | {$t['precision_at_5']['keyword_overlap']} | {$t['coverage']['keyword_overlap']}% |
| TF-IDF and cosine (project) | {$t['precision_at_5']['tfidf_cosine']} | {$t['coverage']['tfidf_cosine']}% |

Queries: {$t['queries']} · resources: {$t['resources']}. Relevance is topic membership in this synthetic corpus, which is a simplification.

## Limitations

- Synthetic data only. Real student data would be needed before any claim about learning.
- Relevance labels for retrieval come from the generator, not from human reviewers (spec §13.2 requires reviewers).
- The EDF simulation runs day by day with one capacity figure; it does not model interruptions or real availability windows.

MD;
    }

    private function stamp(): string
    {
        return now()->toDateTimeString();
    }
}
