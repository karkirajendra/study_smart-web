<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Jobs\StudySmart\RunEvaluation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/** Evaluation reports for administrators: list, read, and queue a new run. */
class StudySmartEvaluationController extends Controller
{
    private const NAME = '/^evaluation-\d{8}-\d{6}$/';

    public function index(): JsonResponse
    {
        $dir = storage_path('app/evaluation');
        $reports = collect(File::exists($dir) ? File::files($dir) : [])
            ->filter(fn ($f) => $f->getExtension() === 'json' && preg_match(self::NAME, $f->getFilenameWithoutExtension()))
            ->sortByDesc(fn ($f) => $f->getFilename())
            ->map(fn ($f) => [
                'name' => $f->getFilenameWithoutExtension(),
                'created_at' => date(DATE_ATOM, $f->getMTime()),
            ])
            ->values();

        return response()->json(['data' => $reports]);
    }

    public function show(string $name): JsonResponse
    {
        abort_unless(preg_match(self::NAME, $name) === 1, 404);
        $path = storage_path("app/evaluation/{$name}.json");
        abort_unless(File::exists($path), 404);

        return response()->json(['name' => $name, 'results' => json_decode(File::get($path), true)]);
    }

    public function run(Request $request): JsonResponse
    {
        RunEvaluation::dispatch();

        return response()->json(['message' => 'The evaluation has been queued. It usually takes under a minute once a queue worker is running.'], 202);
    }
}
