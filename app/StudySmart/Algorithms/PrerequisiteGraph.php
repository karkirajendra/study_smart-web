<?php

declare(strict_types=1);

namespace App\StudySmart\Algorithms;

use InvalidArgumentException;
use SplQueue;

/**
 * Algorithm 1 — Prerequisite learning paths (Kahn's topological sort).
 *
 * Edges are [prerequisiteTopicId, dependentTopicId]. Complexity: O(V + E).
 */
final class PrerequisiteGraph
{
    /**
     * Ordered topics, eligible topics and locked topics with their unmet direct prerequisites.
     *
     * @param  list<int>  $topicIds  published topics in stable catalog order
     * @param  list<array{0:int,1:int}>  $edges
     * @param  list<int>  $masteredTopicIds
     * @return array{order: list<int>, eligible: list<int>, locked: array<int, list<int>>}
     *
     * @throws CyclicPrerequisiteException
     */
    public static function plan(array $topicIds, array $edges, array $masteredTopicIds = []): array
    {
        $order = self::topologicalOrder($topicIds, $edges);
        $mastered = array_fill_keys($masteredTopicIds, true);
        $direct = self::directPrerequisites($edges);

        // allAncestorsMastered[v]: every ancestor prerequisite of v is mastered.
        $allAncestorsMastered = [];
        $eligible = [];
        $locked = [];

        foreach ($order as $topicId) {
            $ok = true;
            $unmet = [];
            foreach ($direct[$topicId] ?? [] as $prerequisite) {
                $prerequisiteMastered = isset($mastered[$prerequisite]);
                if (! $prerequisiteMastered) {
                    $unmet[] = $prerequisite;
                }
                if (! ($prerequisiteMastered && ($allAncestorsMastered[$prerequisite] ?? false))) {
                    $ok = false;
                }
            }
            $allAncestorsMastered[$topicId] = $ok;

            if (isset($mastered[$topicId])) {
                continue; // mastered topics are neither eligible nor locked
            }
            if ($ok) {
                $eligible[] = $topicId;
            } else {
                $locked[$topicId] = $unmet;
            }
        }

        return ['order' => $order, 'eligible' => $eligible, 'locked' => $locked];
    }

    /**
     * @param  list<int>  $topicIds
     * @param  list<array{0:int,1:int}>  $edges
     * @return list<int>
     *
     * @throws CyclicPrerequisiteException
     */
    public static function topologicalOrder(array $topicIds, array $edges): array
    {
        $position = [];
        foreach (array_values($topicIds) as $index => $id) {
            if (isset($position[$id])) {
                throw new InvalidArgumentException("Duplicate topic id {$id}.");
            }
            $position[$id] = $index;
        }

        $adjacency = [];
        $indegree = array_fill_keys(array_keys($position), 0);
        $seen = [];

        foreach ($edges as [$from, $to]) {
            if ($from === $to) {
                throw new CyclicPrerequisiteException("Topic {$from} cannot be its own prerequisite.");
            }
            if (! isset($position[$from], $position[$to])) {
                throw new InvalidArgumentException("Prerequisite edge {$from} -> {$to} references an unknown topic.");
            }
            if (isset($seen["{$from}>{$to}"])) {
                throw new InvalidArgumentException("Duplicate prerequisite edge {$from} -> {$to}.");
            }
            $seen["{$from}>{$to}"] = true;
            $adjacency[$from][] = $to;
            $indegree[$to]++;
        }

        // Deterministic: neighbours are released in catalog order.
        foreach ($adjacency as &$neighbours) {
            usort($neighbours, fn (int $a, int $b): int => $position[$a] <=> $position[$b]);
        }
        unset($neighbours);

        $queue = new SplQueue();
        foreach (array_keys($position) as $id) {
            if ($indegree[$id] === 0) {
                $queue->enqueue($id);
            }
        }

        $order = [];
        while (! $queue->isEmpty()) {
            $current = $queue->dequeue();
            $order[] = $current;
            foreach ($adjacency[$current] ?? [] as $next) {
                if (--$indegree[$next] === 0) {
                    $queue->enqueue($next);
                }
            }
        }

        if (count($order) !== count($position)) {
            throw new CyclicPrerequisiteException('Prerequisite graph contains a cycle; publishing is rejected.');
        }

        return $order;
    }

    /**
     * @param  list<array{0:int,1:int}>  $edges
     * @return array<int, list<int>>  dependent => direct prerequisites
     */
    private static function directPrerequisites(array $edges): array
    {
        $direct = [];
        foreach ($edges as [$from, $to]) {
            $direct[$to][] = $from;
        }

        return $direct;
    }
}
