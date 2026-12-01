<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\StudyPriority;
use PHPUnit\Framework\TestCase;

class StudyPriorityTest extends TestCase
{
    public function test_urgency_rules(): void
    {
        $today = '2026-12-01';

        $this->assertSame(100.0, StudyPriority::urgency('2026-12-01', $today));
        $this->assertSame(100.0, StudyPriority::urgency('2026-11-28', $today));
        $this->assertSame(50.0, StudyPriority::urgency('2026-12-06', $today));
        $this->assertSame(0.0, StudyPriority::urgency('2026-12-20', $today));
        $this->assertSame(0.0, StudyPriority::urgency(null, $today));
    }

    public function test_weighted_priority_components_are_preserved(): void
    {
        // Unknown mastery (W=50), overdue (U=100), default importance (I=50), no due cards (R=0).
        $result = StudyPriority::score(50.0, 100.0, 50.0, 0.0);

        $this->assertSame(60, $result['priority']);
        $this->assertSame(50.0, $result['components']['weakness']);
    }

    public function test_revision_component_is_percentage_of_introduced_cards_due(): void
    {
        $this->assertSame(0.0, StudyPriority::revision(0, 0));
        $this->assertSame(50.0, StudyPriority::revision(10, 5));
    }
}
