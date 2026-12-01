<?php

declare(strict_types=1);

namespace App\Jobs\StudySmart;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Artisan;

/** Runs the spec 13.2 evaluation in the background; results are written to storage/app/evaluation. */
class RunEvaluation implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    public function __construct(public readonly int $seed = 20261201)
    {
    }

    public function handle(): void
    {
        Artisan::call('studysmart:evaluate', ['--seed' => $this->seed]);
    }
}
