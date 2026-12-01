<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartAdminApiTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    private User $manager;

    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();

        $this->manager = User::query()->create(['name' => 'Manager', 'email' => 'm@example.test', 'password' => bcrypt('secret-pass'), 'role' => User::ROLE_CONTENT_MANAGER]);
        $this->student = User::query()->create(['name' => 'Student', 'email' => 's@example.test', 'password' => bcrypt('secret-pass'), 'role' => User::ROLE_STUDENT]);
        // Sign-in requires a verified email, as on the web.
        $this->manager->forceFill(['email_verified_at' => now()])->save();
    }

    public function test_login_issues_a_token_and_rejects_wrong_password(): void
    {
        $this->postJson('/api/v1/studysmart/auth/login', ['email' => 'm@example.test', 'password' => 'secret-pass'])
            ->assertOk()->assertJsonPath('user.can_manage_content', true)->assertJsonStructure(['token']);

        $this->postJson('/api/v1/studysmart/auth/login', ['email' => 'm@example.test', 'password' => 'wrong'])
            ->assertStatus(422);
    }

    public function test_students_cannot_reach_content_management(): void
    {
        Sanctum::actingAs($this->student);

        $this->getJson('/api/v1/studysmart/admin/subjects')->assertStatus(403);
    }

    public function test_manager_creates_catalogue_and_prerequisites_with_cycle_rejection(): void
    {
        Sanctum::actingAs($this->manager);
        $subject = $this->postJson('/api/v1/studysmart/admin/subjects', ['name' => 'DSA', 'is_published' => true])
            ->assertCreated()->json('data');

        $arrays = $this->postJson("/api/v1/studysmart/admin/subjects/{$subject['id']}/topics", ['title' => 'Arrays', 'estimated_minutes' => 60])->assertCreated()->json('data');
        $lists = $this->postJson("/api/v1/studysmart/admin/subjects/{$subject['id']}/topics", ['title' => 'Linked Lists', 'estimated_minutes' => 40])->assertCreated()->json('data');
        $trees = $this->postJson("/api/v1/studysmart/admin/subjects/{$subject['id']}/topics", ['title' => 'Trees', 'estimated_minutes' => 50])->assertCreated()->json('data');

        $this->putJson("/api/v1/studysmart/admin/topics/{$lists['id']}/prerequisites", ['prerequisite_ids' => [$arrays['id']]])->assertOk();
        $this->putJson("/api/v1/studysmart/admin/topics/{$trees['id']}/prerequisites", ['prerequisite_ids' => [$lists['id']]])->assertOk();

        // Arrays depending on Trees closes a cycle: rejected and not persisted.
        $this->putJson("/api/v1/studysmart/admin/topics/{$arrays['id']}/prerequisites", ['prerequisite_ids' => [$trees['id']]])
            ->assertStatus(422)->assertJsonValidationErrors('prerequisite_ids');
        $this->assertDatabaseMissing('ss_topic_prerequisites', ['topic_id' => $arrays['id']]);

        // Self-links are rejected too.
        $this->putJson("/api/v1/studysmart/admin/topics/{$lists['id']}/prerequisites", ['prerequisite_ids' => [$lists['id']]])
            ->assertStatus(422);
    }

    public function test_question_correct_option_must_exist(): void
    {
        Sanctum::actingAs($this->manager);
        $topic = Topic::query()->create(['subject_id' => Subject::query()->create(['name' => 'X', 'slug' => 'x'])->id, 'title' => 'T', 'estimated_minutes' => 30]);

        $this->postJson("/api/v1/studysmart/admin/topics/{$topic->id}/questions", [
            'question' => 'Q?', 'options' => ['a', 'b'], 'correct_option' => 2,
        ])->assertStatus(422)->assertJsonValidationErrors('correct_option');
    }

    public function test_content_with_student_history_is_archived_not_deleted(): void
    {
        Sanctum::actingAs($this->manager);
        $topic = Topic::query()->create(['subject_id' => Subject::query()->create(['name' => 'X', 'slug' => 'x'])->id, 'title' => 'T', 'estimated_minutes' => 30, 'is_published' => true]);
        $question = $this->postJson("/api/v1/studysmart/admin/topics/{$topic->id}/questions", [
            'question' => 'Q?', 'options' => ['a', 'b'], 'correct_option' => 0, 'is_published' => true,
        ])->assertCreated()->json('data');

        $attempt = AssessmentAttempt::query()->create([
            'user_id' => $this->student->id, 'topic_id' => $topic->id, 'submission_uuid' => (string) \Illuminate\Support\Str::uuid(),
            'scored_questions' => 1, 'correct_answers' => 1, 'score' => 100, 'is_valid' => true, 'submitted_at' => now(),
        ]);
        DB::table('ss_attempt_answers')->insert(['attempt_id' => $attempt->id, 'question_id' => $question['id'], 'selected_option' => 0, 'is_correct' => true]);

        $this->deleteJson("/api/v1/studysmart/admin/questions/{$question['id']}")->assertOk();
        $this->assertDatabaseHas('ss_questions', ['id' => $question['id'], 'is_published' => false]);
    }

    public function test_algorithm_config_activation_is_exclusive(): void
    {
        Sanctum::actingAs($this->manager);
        $config = fn (float $alpha) => ['mastery' => ['alpha' => $alpha, 'developing_threshold' => 60, 'mastered_threshold' => 80], 'revision' => ['share' => 0.25, 'minutes_per_card' => 2]];

        $this->postJson('/api/v1/studysmart/admin/algorithm-configs', ['version' => 'v1.0', 'activate' => true, 'config' => $config(0.4)])->assertCreated();
        $this->postJson('/api/v1/studysmart/admin/algorithm-configs', ['version' => 'v1.1', 'activate' => true, 'config' => $config(0.3)])->assertCreated();

        $this->assertSame(1, DB::table('ss_algorithm_configs')->where('is_active', true)->count());
        $this->assertDatabaseHas('ss_algorithm_configs', ['version' => 'v1.1', 'is_active' => true]);
    }
}
