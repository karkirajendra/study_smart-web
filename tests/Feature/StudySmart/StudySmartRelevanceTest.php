<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\Resource;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use App\Services\StudySmart\Evaluation\RelevanceStudy;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartRelevanceTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        $subject = Subject::query()->create(['name' => 'DBMS', 'slug' => 'dbms', 'is_published' => true]);
        $this->topic = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Normalization', 'estimated_minutes' => 45, 'keywords' => 'normal forms dependencies', 'is_published' => true]);
        Resource::query()->create(['topic_id' => $this->topic->id, 'title' => 'Normal forms', 'description' => 'normalization and functional dependencies', 'tags' => 'normal forms', 'type' => 'notes', 'is_published' => true]);
        Resource::query()->create(['topic_id' => $this->topic->id, 'title' => 'General tutorial', 'description' => 'introduction to tables', 'tags' => 'database', 'type' => 'article', 'is_published' => true]);
    }

    private function reviewer(): User
    {
        return User::query()->create(['name' => 'R', 'email' => 'r@example.test', 'password' => 'x', 'role' => 'content_manager']);
    }

    public function test_students_cannot_judge_and_reviewers_can(): void
    {
        Sanctum::actingAs(User::query()->create(['name' => 'S', 'email' => 's@example.test', 'password' => 'x', 'role' => 'student']));
        $this->getJson('/api/v1/studysmart/admin/relevance/queue')->assertForbidden();

        Sanctum::actingAs($this->reviewer());
        $this->getJson('/api/v1/studysmart/admin/relevance/queue')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_a_judgement_is_stored_once_and_removes_the_item_from_the_queue(): void
    {
        $reviewer = $this->reviewer();
        Sanctum::actingAs($reviewer);
        $queue = $this->getJson('/api/v1/studysmart/admin/relevance/queue')->json('data');
        $item = $queue[0];

        $this->postJson('/api/v1/studysmart/admin/relevance/judgements', [
            'query_key' => $item['query_key'], 'query_text' => $item['query_text'], 'resource_id' => $item['resource']['id'], 'relevance' => 2,
        ])->assertOk();
        $this->postJson('/api/v1/studysmart/admin/relevance/judgements', [
            'query_key' => $item['query_key'], 'query_text' => $item['query_text'], 'resource_id' => $item['resource']['id'], 'relevance' => 1,
        ])->assertOk();

        $this->assertDatabaseCount('ss_relevance_judgements', 1);
        $this->assertDatabaseHas('ss_relevance_judgements', ['reviewer_id' => $reviewer->id, 'relevance' => 1]);
        $this->assertCount(1, $this->getJson('/api/v1/studysmart/admin/relevance/queue')->json('data'));
    }

    public function test_a_query_key_that_does_not_match_its_text_is_refused(): void
    {
        Sanctum::actingAs($this->reviewer());
        $this->postJson('/api/v1/studysmart/admin/relevance/judgements', [
            'query_key' => str_repeat('a', 40), 'query_text' => 'something else', 'resource_id' => 1, 'relevance' => 2,
        ])->assertStatus(422);
    }

    public function test_precision_is_only_reported_for_fully_judged_queries(): void
    {
        $study = app(RelevanceStudy::class);
        $this->assertNull($study->summary()['precision_at_5']['tfidf_cosine'], 'no judgements yet, no score');

        Sanctum::actingAs($this->reviewer());
        foreach ($this->getJson('/api/v1/studysmart/admin/relevance/queue')->json('data') as $item) {
            $this->postJson('/api/v1/studysmart/admin/relevance/judgements', [
                'query_key' => $item['query_key'], 'query_text' => $item['query_text'], 'resource_id' => $item['resource']['id'], 'relevance' => 2,
            ])->assertOk();
        }

        $summary = $study->summary();
        $this->assertSame(1, $summary['scored_queries']);
        $this->assertNotNull($summary['precision_at_5']['tfidf_cosine']);
    }
}
