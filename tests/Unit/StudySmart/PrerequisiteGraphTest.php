<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\CyclicPrerequisiteException;
use App\StudySmart\Algorithms\PrerequisiteGraph;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class PrerequisiteGraphTest extends TestCase
{
    public function test_orders_topics_and_locks_advanced_topics_per_spec_illustration(): void
    {
        // Arrays(1) -> Linked Lists(2) -> Trees(3)
        $plan = PrerequisiteGraph::plan([1, 2, 3], [[1, 2], [2, 3]], [1]);

        $this->assertSame([1, 2, 3], $plan['order']);
        $this->assertSame([2], $plan['eligible']);
        $this->assertSame([3 => [2]], $plan['locked']);
    }

    public function test_every_edge_respects_output_order_and_isolated_topics_are_included(): void
    {
        $plan = PrerequisiteGraph::plan([5, 9, 7, 2], [[7, 2], [5, 7]]);

        $this->assertCount(4, $plan['order']);
        $position = array_flip($plan['order']);
        $this->assertLessThan($position[2], $position[7]);
        $this->assertLessThan($position[7], $position[5]);
        $this->assertContains(9, $plan['order']);
    }

    public function test_cycles_are_rejected(): void
    {
        $this->expectException(CyclicPrerequisiteException::class);
        PrerequisiteGraph::topologicalOrder([1, 2, 3], [[1, 2], [2, 3], [3, 1]]);
    }

    public function test_self_links_are_rejected(): void
    {
        $this->expectException(CyclicPrerequisiteException::class);
        PrerequisiteGraph::topologicalOrder([1, 2], [[2, 2]]);
    }

    public function test_unknown_and_duplicate_edges_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        PrerequisiteGraph::topologicalOrder([1, 2], [[1, 2], [1, 2]]);
    }

    public function test_unknown_prerequisites_do_not_qualify_a_topic(): void
    {
        // Topic 2 depends on topic 1, which has no mastery record at all.
        $plan = PrerequisiteGraph::plan([1, 2], [[1, 2]], []);

        $this->assertSame([1], $plan['eligible']);
        $this->assertSame([2 => [1]], $plan['locked']);
    }
}
