<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\CmsPage;
use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudySmartWebWorkflowTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private const INERTIA = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'Accept' => 'text/html, application/xhtml+xml'];

    /** Inertia compares asset versions on GET; the test must send the same version the app serves. */
    private function inertia(): array
    {
        return self::INERTIA + ['X-Inertia-Version' => (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'))];
    }

    private const DATE = '2026-12-01';

    private User $student;

    private Topic $topic;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);

        $this->student = User::query()->create(['name' => 'Asha', 'email' => 'asha@example.test', 'password' => 'Correct-horse-42', 'role' => 'student', 'timezone' => 'UTC']);
        $this->student->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($this->student->fresh(), 'web');

        $subject = Subject::query()->create(['name' => 'DSA', 'slug' => 'dsa', 'is_published' => true]);
        $this->topic = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Arrays', 'estimated_minutes' => 60, 'importance' => 80, 'is_published' => true, 'keywords' => 'array index']);
        foreach (range(1, 5) as $n) {
            Question::query()->create(['topic_id' => $this->topic->id, 'question' => "Q{$n}", 'options' => ['a', 'b'], 'correct_option' => 0, 'is_published' => true]);
        }
    }

    public function test_student_selects_subjects_sets_availability_and_gets_a_plan(): void
    {
        $this->withHeaders($this->inertia())->post('/studysmart/subjects', ['subject_ids' => [$this->topic->subject_id]])->assertRedirect();
        $this->withHeaders($this->inertia())->put('/studysmart/availability', [
            'weekly' => [['weekday' => 1, 'start_minute' => 540, 'end_minute' => 660], ['weekday' => 2, 'start_minute' => 540, 'end_minute' => 600]],
            'dated' => [],
        ])->assertRedirect();

        $this->withHeaders($this->inertia())->get('/studysmart/subjects')->assertOk();
        $this->withHeaders($this->inertia())->get('/studysmart/availability')->assertOk();
        $this->withHeaders($this->inertia())->get('/studysmart/learning-path')->assertOk();

        $this->assertDatabaseCount('ss_availability_windows', 2);
        $this->assertDatabaseHas('ss_user_subjects', ['user_id' => $this->student->id]);
    }

    public function test_dashboard_creates_today_plan_and_item_lifecycle_is_enforced(): void
    {
        DB::table('ss_user_subjects')->insert(['user_id' => $this->student->id, 'subject_id' => $this->topic->subject_id]);
        DB::table('ss_availability_windows')->insert(['user_id' => $this->student->id, 'weekday' => (int) now()->dayOfWeek, 'start_minute' => 540, 'end_minute' => 660, 'created_at' => now(), 'updated_at' => now()]);

        $this->withHeaders($this->inertia())->get('/studysmart')->assertOk();
        $this->assertDatabaseCount('ss_study_plans', 1);
        $item = StudyPlanItem::query()->where('user_id', $this->student->id)->firstOrFail();

        $this->withHeaders($this->inertia())->patch("/studysmart/plan/items/{$item->id}", ['status' => 'completed', 'actual_minutes' => 55])->assertRedirect();
        $item->refresh();
        $this->assertSame('completed', $item->status);
        $this->assertSame(55, $item->actual_minutes);

        // Completed items cannot be reopened (spec §3.2).
        $this->withHeaders($this->inertia())->patch("/studysmart/plan/items/{$item->id}", ['status' => 'in_progress'])->assertSessionHasErrors('status');
    }

    public function test_assessment_is_scored_and_answers_never_reach_the_browser(): void
    {
        DB::table('ss_user_subjects')->insert(['user_id' => $this->student->id, 'subject_id' => $this->topic->subject_id]);
        $page = $this->withHeaders($this->inertia())->get("/studysmart/topics/{$this->topic->id}")->assertOk()->json();
        $this->assertArrayNotHasKey('correct_option', $page['props']['questions'][0]);

        $answers = array_fill_keys(Question::query()->pluck('id')->all(), 0);
        $uuid = '55555555-5555-4555-8555-555555555555';
        $this->withHeaders($this->inertia())->post("/studysmart/topics/{$this->topic->id}/assessment", ['submission_uuid' => $uuid, 'answers' => $answers])->assertRedirect();
        $this->withHeaders($this->inertia())->post("/studysmart/topics/{$this->topic->id}/assessment", ['submission_uuid' => $uuid, 'answers' => $answers])->assertRedirect();

        $this->assertDatabaseHas('ss_topic_masteries', ['topic_id' => $this->topic->id, 'evidence_count' => 1]);
        $this->assertDatabaseCount('ss_assessment_attempts', 1);
    }

    public function test_topics_outside_selected_subjects_are_not_found(): void
    {
        $this->withHeaders($this->inertia())->get("/studysmart/topics/{$this->topic->id}")->assertNotFound();
    }

    public function test_flashcard_review_flow_rates_a_due_card(): void
    {
        DB::table('ss_user_subjects')->insert(['user_id' => $this->student->id, 'subject_id' => $this->topic->subject_id]);
        $card = Flashcard::query()->create(['topic_id' => $this->topic->id, 'prompt' => 'Index cost?', 'answer' => 'O(1)', 'is_published' => true]);
        $this->withHeaders($this->inertia())->post('/studysmart/flashcards/'.$card->id.'/rate', ['quality' => 4, 'review_uuid' => '66666666-6666-4666-8666-666666666666'])
            ->assertRedirect();
        $this->assertDatabaseHas('ss_flashcard_states', ['flashcard_id' => $card->id, 'repetitions' => 1]);
        $this->withHeaders($this->inertia())->get('/studysmart/reviews')->assertOk();
    }

    public function test_profile_security_analytics_and_cms_pages_render(): void
    {
        $this->withHeaders($this->inertia())->put('/studysmart/profile', ['name' => 'Asha K', 'timezone' => 'Asia/Kathmandu'])->assertRedirect();
        $this->assertSame('Asia/Kathmandu', $this->student->fresh()->timezone);

        $this->withHeaders($this->inertia())->get('/studysmart/profile')->assertOk();
        $this->withHeaders($this->inertia())->get('/studysmart/security')->assertOk();
        $this->withHeaders($this->inertia())->get('/studysmart/analytics')->assertOk();

        CmsPage::query()->create(['slug' => 'faq', 'title' => 'FAQ', 'body' => '<p>Hi</p><script>bad()</script>', 'is_published' => true]);
        $response = $this->withHeaders($this->inertia())->get('/studysmart/pages/faq')->assertOk()->json();
        $this->assertStringNotContainsString('<script>', $response['props']['page']['body']);

        CmsPage::query()->create(['slug' => 'draft', 'title' => 'Draft', 'body' => 'x', 'is_published' => false]);
        $this->get('/studysmart/pages/draft')->assertNotFound();
    }
}
