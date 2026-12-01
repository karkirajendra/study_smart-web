<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\FlashcardReview;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * End-to-end feedback loop on in-memory SQLite: onboarding → assessment → plan → review → regenerated plan.
 */
class StudySmartApiTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private const DATE = '2026-12-01';

    private User $student;

    private Topic $arrays;

    private Topic $lists;

    private Topic $trees;

    protected function setUp(): void
    {
        parent::setUp();
        // Apply the account table and the StudySmart schema on this test's in-memory connection.
        $this->migrateStudySmart();

        $this->student = User::query()->create([
            'name' => 'Test Student',
            'email' => 'student@example.test',
            'password' => bcrypt('password'),
        ]);
        Sanctum::actingAs($this->student);

        $subject = Subject::query()->create(['name' => 'DSA', 'slug' => 'dsa', 'is_published' => true]);
        $this->arrays = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Arrays', 'estimated_minutes' => 60, 'importance' => 80, 'is_published' => true, 'sort_order' => 1, 'keywords' => 'array index']);
        $this->lists = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Linked Lists', 'estimated_minutes' => 40, 'importance' => 70, 'is_published' => true, 'sort_order' => 2, 'keywords' => 'linked list pointer']);
        $this->trees = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Trees', 'estimated_minutes' => 50, 'importance' => 60, 'is_published' => true, 'sort_order' => 3]);
        DB::table('ss_topic_prerequisites')->insert([
            ['topic_id' => $this->lists->id, 'prerequisite_topic_id' => $this->arrays->id],
            ['topic_id' => $this->trees->id, 'prerequisite_topic_id' => $this->lists->id],
        ]);
        foreach (range(1, 5) as $n) {
            Question::query()->create(['topic_id' => $this->arrays->id, 'question' => "Q{$n}", 'options' => ['a', 'b'], 'correct_option' => 0, 'is_published' => true]);
        }

        $this->putJson('/api/v1/studysmart/subjects/selected', ['subject_ids' => [$subject->id]])->assertOk();
        $this->putJson('/api/v1/studysmart/availability', ['windows' => [[
            'weekday' => CarbonImmutable::parse(self::DATE)->dayOfWeek,
            'start_minute' => 540,
            'end_minute' => 660,
        ]]])->assertOk();
    }

    public function test_full_loop_assessment_updates_mastery_and_unlocks_next_topic(): void
    {
        $uuid = '11111111-1111-4111-8111-111111111111';
        $answers = [];
        foreach (Question::query()->where('topic_id', $this->arrays->id)->pluck('id') as $questionId) {
            $answers[$questionId] = 0; // all correct
        }

        $this->postJson("/api/v1/studysmart/topics/{$this->arrays->id}/assessments", [
            'submission_uuid' => $uuid, 'answers' => $answers,
        ])->assertOk()->assertJsonPath('data.score', 100);

        $this->assertDatabaseHas('ss_topic_masteries', ['user_id' => $this->student->id, 'topic_id' => $this->arrays->id, 'mastery' => 100]);

        $path = $this->getJson('/api/v1/studysmart/learning-path')->assertOk();
        $this->assertSame([$this->lists->id], $path->json('data.eligible'));
        $this->assertSame($this->trees->id, $path->json('data.locked.0.topic_id'));
    }

    public function test_plan_generation_is_idempotent_and_explains_locked_topics(): void
    {
        $first = $this->postJson('/api/v1/studysmart/plans', ['date' => self::DATE])->assertOk();
        $items = $first->json('data.items');
        // No assessment yet: Arrays is eligible as a diagnostic candidate; Linked Lists and Trees stay locked.
        $this->assertSame(['Arrays'], array_column(array_filter($items, fn ($i) => $i['item_type'] === 'learning'), 'title'));
        $this->assertSame(['Linked Lists', 'Trees'], array_column($first->json('data.deferred'), 'title'));
        $this->assertStringContainsString('Locked', $first->json('data.deferred.0.reason'));
        $this->assertSame(60, $first->json('data.planned_minutes'));

        // Identical state → identical plan, no duplicate items.
        $this->postJson('/api/v1/studysmart/plans', ['date' => self::DATE])->assertOk();
        $this->assertSame(count($items), StudyPlanItem::query()->where('user_id', $this->student->id)->count());
    }

    public function test_assessment_submission_is_applied_at_most_once(): void
    {
        $uuid = '22222222-2222-4222-8222-222222222222';
        $answers = array_fill_keys(Question::query()->where('topic_id', $this->arrays->id)->pluck('id')->all(), 0);

        $this->postJson("/api/v1/studysmart/topics/{$this->arrays->id}/assessments", ['submission_uuid' => $uuid, 'answers' => $answers])->assertOk();
        $this->postJson("/api/v1/studysmart/topics/{$this->arrays->id}/assessments", ['submission_uuid' => $uuid, 'answers' => $answers])->assertOk();

        $this->assertSame(1, AssessmentAttempt::query()->count());
        $this->assertDatabaseHas('ss_topic_masteries', ['topic_id' => $this->arrays->id, 'evidence_count' => 1]);
    }

    public function test_incomplete_or_short_assessments_do_not_update_mastery(): void
    {
        $this->postJson("/api/v1/studysmart/topics/{$this->arrays->id}/assessments", [
            'submission_uuid' => '33333333-3333-4333-8333-333333333333',
            'answers' => [Question::query()->where('topic_id', $this->arrays->id)->value('id') => 0],
        ])->assertOk()->assertJsonPath('data.is_valid', false);

        $this->assertDatabaseMissing('ss_topic_masteries', ['topic_id' => $this->arrays->id]);
    }

    public function test_flashcard_rating_follows_sm2_and_duplicates_are_ignored(): void
    {
        $card = Flashcard::query()->create(['topic_id' => $this->arrays->id, 'prompt' => 'Index cost?', 'answer' => 'O(1)', 'is_published' => true]);
        $uuid = '44444444-4444-4444-8444-444444444444';

        $this->postJson("/api/v1/studysmart/flashcards/{$card->id}/reviews", ['quality' => 5, 'review_uuid' => $uuid, 'date' => self::DATE])
            ->assertOk()->assertJsonPath('state.interval_days', 1)->assertJsonPath('state.next_review_date', '2026-12-02');
        $this->postJson("/api/v1/studysmart/flashcards/{$card->id}/reviews", ['quality' => 5, 'review_uuid' => $uuid, 'date' => self::DATE])
            ->assertOk()->assertJsonPath('duplicate', true);

        $this->assertSame(1, FlashcardReview::query()->count());
    }

    public function test_cyclic_prerequisites_are_rejected_when_planning(): void
    {
        DB::table('ss_topic_prerequisites')->insert(['topic_id' => $this->arrays->id, 'prerequisite_topic_id' => $this->trees->id]);

        $this->postJson('/api/v1/studysmart/plans', ['date' => self::DATE])->assertStatus(422);
    }

    public function test_api_requires_authentication(): void
    {
        $this->app['auth']->forgetGuards();

        $this->getJson('/api/v1/studysmart/subjects')->assertStatus(401);
    }
}
