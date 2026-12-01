<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\StudySmart;

use App\Http\Controllers\Controller;
use App\Services\StudySmart\Evaluation\RelevanceStudy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Relevance judging by reviewers (content managers and administrators). */
class StudySmartRelevanceController extends Controller
{
    public function queue(Request $request, RelevanceStudy $study): JsonResponse
    {
        return response()->json(['data' => $study->queueFor($request->user()->id)]);
    }

    public function judge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'query_key' => ['required', 'string', 'size:40'],
            'query_text' => ['required', 'string', 'max:500'],
            'resource_id' => ['required', 'integer', 'exists:ss_resources,id'],
            'relevance' => ['required', 'integer', Rule::in([0, 1, 2])],
        ]);
        abort_unless($data['query_key'] === RelevanceStudy::queryKey($data['query_text']), 422, 'The query does not match its key.');

        DB::table('ss_relevance_judgements')->updateOrInsert(
            ['reviewer_id' => $request->user()->id, 'query_key' => $data['query_key'], 'resource_id' => $data['resource_id']],
            ['query_text' => $data['query_text'], 'relevance' => $data['relevance'], 'updated_at' => now(), 'created_at' => now()],
        );

        return response()->json(['saved' => true]);
    }

    public function summary(RelevanceStudy $study): JsonResponse
    {
        return response()->json(['data' => $study->summary()]);
    }
}
