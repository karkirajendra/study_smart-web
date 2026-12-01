<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\StudyPlan;
use App\Models\StudySmart\StudyPlanItem;
use App\Models\StudySmart\StudentProfile;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use App\Services\StudySmart\StudyPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudySmartPhaseSixTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private const DATE = '2026-12-07'; // a Monday

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function student(string $name = 'Asha'): User
    {
        static $n = 0;
        $user = User::query()->create(['name' => $name, 'email' => 'p6'.(++$n).'@example.test', 'password' => 'x', 'role' => 'student', 'timezone' => 'UTC']);
        StudentProfile::query()->create(['user_id' => $user->id, 'weekly_target_minutes' => 600]);

        return $user;
    }

    private function subject(): Subject
    {
        return Subject::query()->firstOrCreate(['slug' => 'dsa'], ['name' => 'DSA', 'is_published' => true]);
    }

    private function topic(string $title, int $minutes = 60, int $importance = 80, ?Subject $subject = null): Topic
    {
        return Topic::query()->create(['subject_id' => ($subject ?? $this->subject())->id, 'title' => $title, 'estimated_minutes' => $minutes, 'importance' => $importance, 'is_published' => true]);
    }

    private function select(User $user, Subject $subject): void
    {
        DB::table('ss_user_subjects')->insertOrIgnore(['user_id' => $user->id, 'subject_id' => $subject->id]);
    }

    private function window(User $user, int $start, int $end, ?int $weekday = 1): void
    {
        DB::table('ss_availability_windows')->insert(['user_id' => $user->id, 'weekday' => $weekday, 'start_minute' => $start, 'end_minute' => $end, 'created_at' => now(), 'updated_at' => now()]);
    }

    public function test_different_profiles_receive_explainably_different_plans(): void
    {
        $subject = $this->subject();
        $arrays = $this->topic('Arrays', 60, 80, $subject);
        $lists = $this->topic('Linked Lists', 40, 70, $subject);

        $short = $this->student('Short');
        $long = $this->student('Long');
        foreach ([$short, $long] as $u) {
            $this->select($u, $subject);
        }
        $this->window($short, 540, 570);   // 30 minutes
        $this->window($long, 540, 720);    // 180 minutes

        $shortPlan = app(StudyPlanService::class)->generate($short, self::DATE);
        $longPlan = app(StudyPlanService::class)->generate($long, self::DATE);

        $this->assertLessThan($longPlan->planned_minutes, $shortPlan->planned_minutes);
        $this->assertNotSame(
            $shortPlan->items->pluck('title')->sort()->values()->all(),
            $longPlan->items->pluck('title')->sort()->values()->all(),
        );
        $this->assertNotNull($arrays->id);
        $this->assertNotNull($lists->id);
    }

    public function test_an_assessment_changes_future_plans_but_never_rewrites_history(): void
    {
        $subject = $this->subject();
        $arrays = $this->topic('Arrays', 60, 80, $subject);
        $lists = $this->topic('Linked Lists', 40, 70, $subject);
        DB::table('ss_topic_prerequisites')->insert(['topic_id' => $lists->id, 'prerequisite_topic_id' => $arrays->id]);
        $questions = collect(range(1, 5))->map(fn ($n) => Question::query()->create([
            'topic_id' => $arrays->id, 'question' => "Q{$n}", 'options' => ['a', 'b'], 'correct_option' => 0, 'is_published' => true,
        ]));

        $student = $this->student();
        $this->select($student, $subject);
        $this->window($student, 540, 720);

        $before = app(StudyPlanService::class)->learningPath($student)['graph'];
        $this->assertSame([$arrays->id], $before['eligible']);

        $answers = $questions->mapWithKeys(fn (Question $q) => [$q->id => 0])->all();
        app(StudyPlanService::class)->submitAssessment($student, $arrays, '88888888-8888-4888-8888-888888888888', $answers);

        $after = app(StudyPlanService::class)->learningPath($student)['graph'];
        $this->assertContains($lists->id, $after['eligible'], 'mastering Arrays unlocks Linked Lists');

        $attempt = AssessmentAttempt::query()->firstOrFail();
        $this->assertSame(100.0, (float) $attempt->score);
        $this->assertSame(5, $attempt->answers()->count(), 'answers are kept with the attempt');
    }

    public function test_fragmented_windows_are_packed_without_overlap_or_overflow(): void
    {
        $subject = $this->subject();
        $this->topic('Graphs', 60, 95, $subject);
        $this->topic('SQL joins', 40, 80, $subject);
        $this->topic('Java OOP', 30, 65, $subject);
        $this->topic('Operating systems', 50, 85, $subject);

        $student = $this->student();
        $this->select($student, $subject);
        $this->window($student, 540, 600);   // 60 minutes
        $this->window($student, 660, 740);   // 80 minutes, after a gap

        $plan = app(StudyPlanService::class)->generate($student, self::DATE);

        $spans = $plan->items->map(fn ($i) => [$i->start_minute, $i->end_minute])->sortBy(0)->values();
        for ($i = 1; $i < $spans->count(); $i++) {
            $this->assertGreaterThanOrEqual($spans[$i - 1][1], $spans[$i][0], 'items must not overlap');
        }
        foreach ($plan->items as $item) {
            $inWindow = ($item->start_minute >= 540 && $item->end_minute <= 600) || ($item->start_minute >= 660 && $item->end_minute <= 740);
            $this->assertTrue($inWindow, "item {$item->title} lies inside an availability window");
        }
        $this->assertLessThanOrEqual(140, $plan->planned_minutes);
    }

    public function test_weekly_target_overload_is_warned_not_hidden(): void
    {
        $subject = $this->subject();
        $this->topic('Long topic', 240, 80, $subject);
        $student = $this->student();
        $student->profile->update(['weekly_target_minutes' => 120]);
        $this->select($student, $subject);
        $this->window($student, 540, 900);

        $plan = app(StudyPlanService::class)->generate($student, self::DATE);

        $this->assertTrue(collect($plan->warnings)->contains(fn ($w) => str_contains($w, 'over your weekly target')));
    }

    public function test_forecast_covers_seven_days_and_saves_nothing(): void
    {
        $subject = $this->subject();
        $this->topic('Arrays', 60, 80, $subject);
        $student = $this->student();
        $this->select($student, $subject);
        $this->window($student, 540, 660);

        $rows = app(StudyPlanService::class)->forecast($student, CarbonImmutable::parse(self::DATE));

        $this->assertCount(7, $rows);
        $this->assertTrue($rows[0]['provisional']);
        $this->assertSame(0, StudyPlan::query()->count(), 'forecasting never saves a plan');
    }

    public function test_a_plan_item_can_be_rescheduled_and_is_kept_as_deferred(): void
    {
        $subject = $this->subject();
        $this->topic('Arrays', 60, 80, $subject);
        $student = $this->student();
        $this->select($student, $subject);
        $this->window($student, 540, 660);
        $item = app(StudyPlanService::class)->generate($student, self::DATE)->items->firstWhere('item_type', 'learning');

        $this->actingAs($student, 'web');
        $this->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
            ->post("/studysmart/plan/items/{$item->id}/reschedule", ['date' => '2026-12-08'])->assertRedirect();

        $this->assertSame('deferred', $item->fresh()->status);
    }

    public function test_tasks_can_be_edited_and_only_by_their_owner(): void
    {
        $owner = $this->student();
        $other = $this->student('Other');
        $task = AcademicTask::query()->create(['user_id' => $owner->id, 'title' => 'Essay', 'kind' => 'assignment', 'deadline' => '2026-12-20', 'remaining_minutes' => 120, 'status' => 'pending']);

        $this->actingAs($other, 'web');
        $this->put("/studysmart/tasks/{$task->id}", ['title' => 'Hacked', 'deadline' => '2026-12-20', 'remaining_minutes' => 1, 'status' => 'pending'])->assertNotFound();

        $this->actingAs($owner, 'web');
        $this->put("/studysmart/tasks/{$task->id}", ['title' => 'Essay v2', 'deadline' => '2026-12-22', 'remaining_minutes' => 0, 'status' => 'pending'])->assertRedirect();

        $task->refresh();
        $this->assertSame('Essay v2', $task->title);
        $this->assertSame('completed', $task->status, 'zero remaining effort means finished');
    }

    public function test_onboarding_checklist_reports_each_step(): void
    {
        $student = $this->student();
        $this->actingAs($student, 'web');
        $headers = ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'))];

        $page = $this->withHeaders($headers)->get('/studysmart/onboarding')->assertOk()->json();
        $this->assertFalse($page['props']['complete']);
        $this->assertFalse($page['props']['steps'][0]['done']);

        $subject = $this->subject();
        $this->select($student, $subject);
        $this->window($student, 540, 600);
        $page = $this->withHeaders($headers)->get('/studysmart/onboarding')->assertOk()->json();
        $this->assertTrue($page['props']['steps'][0]['done']);
        $this->assertTrue($page['props']['steps'][1]['done']);
    }
}
