<?php

declare(strict_types=1);

namespace Tests\Unit\StudySmart;

use App\StudySmart\Algorithms\TfIdfRanker;
use PHPUnit\Framework\TestCase;

class TfIdfRankerTest extends TestCase
{
    public function test_identical_text_scores_one(): void
    {
        $resources = [['id' => 1, 'title' => 'SQL joins', 'type' => 'notes']];

        $result = TfIdfRanker::rank('SQL joins', $resources);

        $this->assertFalse($result['fallback']);
        $this->assertEqualsWithDelta(1.0, $result['results'][0]['score'], 1e-6);
    }

    public function test_disjoint_text_is_not_returned_and_falls_back_explicitly(): void
    {
        $resources = [['id' => 1, 'title' => 'Operating systems', 'description' => 'processes and threads']];
        $fallback = [['id' => 99, 'title' => 'Curated starter', 'type' => 'notes']];

        $result = TfIdfRanker::rank('relational algebra', $resources, 5, $fallback);

        $this->assertTrue($result['fallback']);
        $this->assertFalse($result['coverage']);
        $this->assertTrue($result['results'][0]['fallback']);
        $this->assertNull($result['results'][0]['score']);
    }

    public function test_normal_forms_outrank_a_general_database_tutorial(): void
    {
        $resources = [
            ['id' => 'general', 'title' => 'General database tutorial', 'description' => 'introduction to databases and tables', 'type' => 'article'],
            ['id' => 'nf', 'title' => 'Normal forms', 'description' => 'database normalization and functional dependencies', 'type' => 'notes'],
        ];

        $result = TfIdfRanker::rank('database normalization and functional dependencies', $resources);

        $this->assertSame('nf', $result['results'][0]['resource']['id']);
    }

    public function test_technical_tokens_are_kept(): void
    {
        $this->assertContains('c++', TfIdfRanker::tokenize('C++ basics and OOP'));
        $this->assertContains('oop', TfIdfRanker::tokenize('C++ basics and OOP'));
    }

    public function test_empty_query_and_corpus_do_not_divide_by_zero(): void
    {
        $this->assertTrue(TfIdfRanker::rank('', [])['fallback']);
        $this->assertTrue(TfIdfRanker::rank('anything', [['id' => 1, 'title' => '']])['fallback']);
    }
}
