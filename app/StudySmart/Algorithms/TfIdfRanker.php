<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

/**
 * Algorithm 6 — Learning resource recommendation (TF-IDF + cosine similarity).
 *
 * TF(t,d) = count / retained tokens; IDF(t) = ln((N+1)/(df+1)) + 1; w = TF × IDF.
 * Query terms outside the corpus vocabulary are ignored and the query is never part of the corpus.
 */
final class TfIdfRanker
{
    /** Common English words removed before indexing. Technical tokens such as sql, oop and c++ are kept. */
    private const STOP_WORDS = [
        'a', 'an', 'and', 'are', 'as', 'at', 'be', 'by', 'for', 'from', 'has', 'have', 'in', 'is', 'it',
        'its', 'of', 'on', 'or', 'that', 'the', 'this', 'to', 'was', 'were', 'will', 'with', 'you', 'your',
    ];

    /** Preferred resource type order used as a tie-breaker (lower index wins). */
    public const TYPE_PREFERENCE = ['notes', 'video', 'article', 'book', 'exercise'];

    /**
     * @param  list<array{id: int|string, title: string, description?: string, tags?: string, type?: string, topic_id?: int|string}>  $resources
     *        pre-filtered to published resources linked to the topic or its subject
     * @param  list<array{id: int|string, title: string, description?: string, tags?: string, type?: string}>  $fallback
     *        curated topic-linked resources returned only when no positive match exists
     * @return array{results: list<array<string, mixed>>, fallback: bool, coverage: bool}
     */
    public static function rank(string $queryText, array $resources, int $limit = 5, array $fallback = []): array
    {
        $documents = [];
        foreach ($resources as $resource) {
            $documents[] = [
                'resource' => $resource,
                'tokens' => self::tokenize(self::documentText($resource)),
            ];
        }

        $n = count($documents);
        $df = [];
        foreach ($documents as $document) {
            foreach (array_keys(array_count_values($document['tokens'])) as $term) {
                $df[$term] = ($df[$term] ?? 0) + 1;
            }
        }

        $idf = [];
        foreach ($df as $term => $count) {
            $idf[$term] = log(($n + 1) / ($count + 1)) + 1.0;
        }

        $queryTokens = array_filter(self::tokenize($queryText), static fn (string $t): bool => isset($idf[$t]));
        $queryVector = self::weights($queryTokens, $idf);
        $queryNorm = self::norm($queryVector);

        $scored = [];
        foreach ($documents as $document) {
            $vector = self::weights($document['tokens'], $idf);
            $norm = self::norm($vector);
            $score = ($queryNorm == 0.0 || $norm == 0.0) ? 0.0 : self::dot($queryVector, $vector) / ($queryNorm * $norm);
            if ($score <= 0.0) {
                continue;
            }
            $matched = array_values(array_intersect(array_keys($queryVector), array_keys($vector)));
            sort($matched);
            $scored[] = [
                'resource' => $document['resource'],
                'score' => round($score, 6),
                'matched_terms' => $matched,
            ];
        }

        usort($scored, static function (array $a, array $b): int {
            $typeA = array_search($a['resource']['type'] ?? '', self::TYPE_PREFERENCE, true);
            $typeB = array_search($b['resource']['type'] ?? '', self::TYPE_PREFERENCE, true);
            $typeA = $typeA === false ? PHP_INT_MAX : $typeA;
            $typeB = $typeB === false ? PHP_INT_MAX : $typeB;

            return [-$a['score'], $typeA, (string) $a['resource']['id']]
                <=> [-$b['score'], $typeB, (string) $b['resource']['id']];
        });

        if ($scored === []) {
            $items = array_slice($fallback, 0, $limit);

            return [
                'results' => array_map(static fn (array $r): array => [
                    'resource' => $r, 'score' => null, 'matched_terms' => [], 'fallback' => true,
                ], $items),
                'fallback' => true,
                'coverage' => false,
            ];
        }

        return [
            'results' => array_map(
                static fn (array $row): array => $row + ['fallback' => false],
                array_slice($scored, 0, $limit),
            ),
            'fallback' => false,
            'coverage' => true,
        ];
    }

    /**
     * @return list<string>
     */
    public static function tokenize(string $text): array
    {
        $text = mb_strtolower(preg_replace('/\s+/u', ' ', trim($text)) ?? '');
        preg_match_all('/[\p{L}\p{N}][\p{L}\p{N}+#]*/u', $text, $matches);

        return array_values(array_filter(
            $matches[0],
            static fn (string $token): bool => ! in_array($token, self::STOP_WORDS, true),
        ));
    }

    /**
     * @param  list<string>  $tokens
     * @param  array<string, float>  $idf
     * @return array<string, float>
     */
    private static function weights(array $tokens, array $idf): array
    {
        $total = count($tokens);
        if ($total === 0) {
            return [];
        }
        $vector = [];
        foreach (array_count_values($tokens) as $term => $count) {
            if (isset($idf[$term])) {
                $vector[$term] = ($count / $total) * $idf[$term];
            }
        }

        return $vector;
    }

    /** @param  array<string, float>  $vector */
    private static function norm(array $vector): float
    {
        return sqrt(array_sum(array_map(static fn (float $w): float => $w * $w, $vector)));
    }

    /**
     * @param  array<string, float>  $a
     * @param  array<string, float>  $b
     */
    private static function dot(array $a, array $b): float
    {
        $sum = 0.0;
        foreach ($a as $term => $weight) {
            $sum += $weight * ($b[$term] ?? 0.0);
        }

        return $sum;
    }

    /** @param  array{title: string, description?: string, tags?: string}  $resource */
    private static function documentText(array $resource): string
    {
        return implode(' ', array_filter([
            $resource['title'] ?? '',
            $resource['description'] ?? '',
            $resource['tags'] ?? '',
        ]));
    }
}
