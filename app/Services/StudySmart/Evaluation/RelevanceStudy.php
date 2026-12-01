<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Evaluation;

use App\Models\StudySmart\Resource;
use App\Models\StudySmart\Topic;
use App\StudySmart\Algorithms\TfIdfRanker;
use Illuminate\Support\Facades\DB;

/**
 * Relevance judgements by human reviewers and the Precision@5 they support (spec 13.2).
 * A query is only scored when every result shown for it has been judged, so an unjudged result is never
 * silently counted as wrong.
 */
final class RelevanceStudy
{
    public const K = 5;

    /** The query a topic produces, the same text the student-facing recommender uses. */
    public static function queryFor(Topic $topic): string
    {
        return trim($topic->title.' '.($topic->keywords ?? ''));
    }

    public static function queryKey(string $query): string
    {
        return sha1(mb_strtolower($query));
    }

    /** @return list<array{query_key: string, query_text: string, topic_id: int, resource: array<string, mixed>}> */
    public function queueFor(int $reviewerId, int $limit = 10): array
    {
        $items = [];
        foreach (Topic::query()->where('is_published', true)->orderBy('id')->get() as $topic) {
            $query = self::queryFor($topic);
            $key = self::queryKey($query);
            $judged = DB::table('ss_relevance_judgements')->where('reviewer_id', $reviewerId)->where('query_key', $key)->pluck('resource_id')->all();
            foreach ($this->pool($topic) as $resource) {
                if (in_array($resource->id, $judged, true)) {
                    continue;
                }
                $items[] = ['query_key' => $key, 'query_text' => $query, 'topic_id' => $topic->id, 'resource' => $this->present($resource)];
                if (count($items) >= $limit) {
                    return $items;
                }
            }
        }

        return $items;
    }

    /** @return array{queries: int, scored_queries: int, precision_at_5: array<string, float|null>, judgements: int} */
    public function summary(): array
    {
        $topics = Topic::query()->where('is_published', true)->get();
        $precision = ['keyword_overlap' => [], 'tfidf_cosine' => []];
        $scored = 0;

        foreach ($topics as $topic) {
            $query = self::queryFor($topic);
            $key = self::queryKey($query);
            $judgements = DB::table('ss_relevance_judgements')->where('query_key', $key)
                ->selectRaw('resource_id, MAX(relevance) as relevance')->groupBy('resource_id')->pluck('relevance', 'resource_id')->all();
            if ($judgements === []) {
                continue;
            }
            $pool = $this->pool($topic);
            $rankings = [
                'keyword_overlap' => $this->keywordRank($query, $pool),
                'tfidf_cosine' => $this->tfidfRank($query, $pool),
            ];
            $complete = true;
            foreach ($rankings as $ids) {
                foreach ($ids as $id) {
                    if (! array_key_exists($id, $judgements)) {
                        $complete = false;
                    }
                }
            }
            if (! $complete) {
                continue;
            }
            $scored++;
            foreach ($rankings as $method => $ids) {
                $relevant = count(array_filter($ids, fn ($id) => $judgements[$id] >= 1));
                $precision[$method][] = $relevant / self::K;
            }
        }

        return [
            'queries' => $topics->count(),
            'scored_queries' => $scored,
            'precision_at_5' => [
                'keyword_overlap' => $scored === 0 ? null : round(array_sum($precision['keyword_overlap']) / $scored, 3),
                'tfidf_cosine' => $scored === 0 ? null : round(array_sum($precision['tfidf_cosine']) / $scored, 3),
            ],
            'judgements' => DB::table('ss_relevance_judgements')->count(),
        ];
    }

    /** Candidate pool for a topic: published resources of the topic or its subject. */
    private function pool(Topic $topic)
    {
        $subjectTopics = Topic::query()->where('subject_id', $topic->subject_id)->pluck('id');

        return Resource::query()->where('is_published', true)
            ->where(fn ($q) => $q->where('topic_id', $topic->id)->orWhereIn('topic_id', $subjectTopics))
            ->orderBy('id')->get();
    }

    /** @return list<int> */
    private function keywordRank(string $query, $pool): array
    {
        $tokens = TfIdfRanker::tokenize($query);
        $scored = [];
        foreach ($pool as $r) {
            $overlap = count(array_intersect($tokens, TfIdfRanker::tokenize($this->text($r))));
            if ($overlap > 0) {
                $scored[] = ['id' => $r->id, 'score' => $overlap];
            }
        }
        usort($scored, fn ($a, $b) => [$b['score'], $a['id']] <=> [$a['score'], $b['id']]);

        return array_map(fn ($row) => $row['id'], array_slice($scored, 0, self::K));
    }

    /** @return list<int> */
    private function tfidfRank(string $query, $pool): array
    {
        $rows = $pool->map(fn (Resource $r) => $this->present($r))->all();

        return array_map(fn ($row) => $row['resource']['id'], TfIdfRanker::rank($query, $rows, self::K)['results']);
    }

    private function text(Resource $r): string
    {
        return implode(' ', array_filter([$r->title, $r->description, $r->tags]));
    }

    /** @return array<string, mixed> */
    private function present(Resource $r): array
    {
        return ['id' => $r->id, 'title' => $r->title, 'description' => $r->description, 'tags' => $r->tags, 'type' => $r->type, 'topic_id' => $r->topic_id];
    }
}
