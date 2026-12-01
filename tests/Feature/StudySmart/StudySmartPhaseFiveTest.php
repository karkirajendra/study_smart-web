<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\Question;
use App\Models\StudySmart\StudyPlan;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use App\Services\StudySmart\Review\CatchUp;
use App\Services\StudySmart\Review\StudyRhythm;
use App\Services\StudySmart\Review\WeeklyReview;
use App\Services\StudySmart\StudyPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudySmartPhaseFiveTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function student(string $tz = 'UTC'): User
    {
        static $n = 0;
        $user = User::query()->create(['name' => 'Asha', 'email' => 'asha'.(++$n).'@example.test', 'password' => 'x', 'role' => 'student', 'timezone' => $tz]);
        $subject = Subject::query()->firstOrCreate(['slug' => 'dsa'], ['name' => 'DSA', 'is_published' => true]);
        DB::table('ss_user_subjects')->insertOrIgnore(['user_id' => $user->id, 'subject_id' => $subject->id]);
        DB::table('ss_availability_windows')->insert(['user_id' => $user->id, 'weekday' => 1, 'start_minute' => 540, 'end_minute' => 660, 'created_at' => now(), 'updated_at' => now()]);

        return $user;
    }

    private function topic(string $title = 'Arrays', int $minutes = 60): Topic
    {
        $subject = Subject::query()->firstOrCreate(['slug' => 'dsa'], ['name' => 'DSA', 'is_published' => true]);

        return Topic::query()->create(['subject_id' => $subject->id, 'title' => $title, 'estimated_minutes' => $minutes, 'importance' => 80, 'is_published' => true]);
    }

    public function test_plan_items_keep_the_priority_components_behind_them(): void
    {
        $user = $this->student();
        $this->topic();
        $plan = app(StudyPlanService::class)->generate($user, '2026-12-07');

        $learning = $plan->items->firstWhere('item_type', 'learning');
        $this->assertNotNull($learning->explanation);
        $this->assertSame(['weakness', 'urgency', 'importance', 'revision'], array_keys($learning->explanation));
        $this->assertEqualsWithDelta(50.0, $learning->explanation['weakness'], 1e-9, 'unknown mastery counts as 50');
    }

    public function test_completing_an_item_records_when_it_was_finished(): void
    {
        $user = $this->student();
        $this->topic();
        $item = app(StudyPlanService::class)->generate($user, '2026-12-07')->items->firstWhere('item_type', 'learning');

        app(StudyPlanService::class)->transitionItem($item, 'completed');

        $this->assertNotNull($item->fresh()->completed_at);
    }

    public function test_weekly_review_compares_planned_with_done_and_does_not_flatter(): void
    {
        $user = $this->student();
        $plan = StudyPlan::query()->create(['user_id' => $user->id, 'plan_date' => '2026-12-05', 'algorithm_config_version' => 'v1.0']);
        StudyPlanItem::query()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id, 'item_type' => 'learning', 'title' => 'A', 'start_minute' => 540, 'end_minute' => 600, 'planned_minutes' => 60, 'actual_minutes' => 30, 'status' => 'completed', 'reason' => 'r']);
        StudyPlanItem::query()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id, 'item_type' => 'learning', 'title' => 'B', 'start_minute' => 600, 'end_minute' => 640, 'planned_minutes' => 40, 'status' => 'skipped', 'reason' => 'r']);

        $review = app(WeeklyReview::class)->forUser($user, CarbonImmutable::parse('2026-12-07'));

        $this->assertSame(100, $review['planned_minutes']);
        $this->assertSame(30, $review['done_minutes']);
        $this->assertSame(30.0, $review['accuracy_percent']);
        $this->assertSame(1, $review['skipped']);
        $this->assertCount(7, $review['days']);
    }

    public function test_catch_up_carries_missed_work_forward_and_keeps_history(): void
    {
        $user = $this->student();
        $this->topic();
        $earlier = StudyPlan::query()->create(['user_id' => $user->id, 'plan_date' => '2026-12-05', 'algorithm_config_version' => 'v1.0']);
        $missed = StudyPlanItem::query()->create(['study_plan_id' => $earlier->id, 'user_id' => $user->id, 'item_type' => 'learning', 'title' => 'Missed', 'start_minute' => 540, 'end_minute' => 600, 'planned_minutes' => 60, 'status' => 'pending', 'reason' => 'r']);

        $today = CarbonImmutable::parse('2026-12-07');
        $this->assertSame(1, app(CatchUp::class)->missed($user, $today)['count']);

        $result = app(CatchUp::class)->apply($user, $today);

        $this->assertSame(1, $result['deferred']);
        $this->assertSame('deferred', $missed->fresh()->status, 'kept for the record, not deleted');
        $this->assertSame(0, app(CatchUp::class)->missed($user, $today)['count']);
    }

    public function test_study_rhythm_buckets_completions_by_local_weekday_and_hour(): void
    {
        $user = $this->student('Asia/Kathmandu');
        $plan = StudyPlan::query()->create(['user_id' => $user->id, 'plan_date' => '2026-12-01', 'algorithm_config_version' => 'v1.0']);
        // 03:00 UTC is 08:45 in Kathmandu, a Tuesday (weekday 2).
        StudyPlanItem::query()->create(['study_plan_id' => $plan->id, 'user_id' => $user->id, 'item_type' => 'learning', 'title' => 'A', 'start_minute' => 0, 'end_minute' => 30, 'planned_minutes' => 30, 'status' => 'completed', 'reason' => 'r', 'completed_at' => '2026-12-01 03:00:00']);

        $rhythm = app(StudyRhythm::class)->forUser($user, CarbonImmutable::parse('2026-12-02 00:00:00', 'UTC'));

        $this->assertSame(1, $rhythm['matrix'][2][8]);
        $this->assertSame(1, $rhythm['total']);
    }

    public function test_pages_render_for_the_new_screens(): void
    {
        $user = $this->student();
        $this->actingAs($user, 'web');
        $headers = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'))];

        $this->withHeaders($headers)->get('/studysmart/review/week')->assertOk();
        $this->withHeaders($headers)->get('/studysmart/analytics')->assertOk();
        $this->withHeaders($headers)->post('/studysmart/plan/catch-up')->assertRedirect();
    }
}
