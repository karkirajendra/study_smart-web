<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\AppNotification;
use App\Models\StudySmart\AssessmentAttempt;
use App\Models\StudySmart\AuditLog;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\StudentProfile;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\Models\User;
use App\Services\StudySmart\StudyPlanService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartPhaseOneTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
    }

    private function user(string $role): User
    {
        static $n = 0;
        return User::query()->create(['name' => $role, 'email' => $role.(++$n).'@example.test', 'password' => 'x', 'role' => $role]);
    }

    public function test_permissions_decide_access_not_role_names(): void
    {
        $this->assertTrue($this->user('student')->hasPermission('studysmart.learn'));
        $this->assertFalse($this->user('student')->canManageStudySmartContent());
        $this->assertTrue($this->user('content_manager')->canManageStudySmartContent());
        $this->assertFalse($this->user('content_manager')->hasPermission('studysmart.settings.manage'));
        $this->assertTrue($this->user('admin')->hasPermission('studysmart.audit.view'));
    }

    public function test_answers_record_the_question_version_the_student_saw(): void
    {
        $student = $this->user('student');
        $subject = Subject::query()->create(['name' => 'DSA', 'slug' => 'dsa', 'is_published' => true]);
        $topic = Topic::query()->create(['subject_id' => $subject->id, 'title' => 'Arrays', 'estimated_minutes' => 30, 'is_published' => true]);
        $questions = collect(range(1, 5))->map(fn ($n) => Question::query()->create([
            'topic_id' => $topic->id, 'question' => "Q{$n}", 'options' => ['a', 'b'], 'correct_option' => 0, 'is_published' => true,
        ]));
        $questions->first()->update(['version' => 3]);

        $answers = $questions->mapWithKeys(fn (Question $q) => [$q->id => 0])->all();
        app(StudyPlanService::class)->submitAssessment($student, $topic->fresh(), '77777777-7777-4777-8777-777777777777', $answers);

        $this->assertDatabaseHas('ss_attempt_answers', ['question_id' => $questions->first()->id, 'question_version' => 3]);
        $this->assertSame(1, AssessmentAttempt::query()->count());
    }

    public function test_admin_changes_are_audited_and_secrets_are_redacted(): void
    {
        $manager = $this->user('admin');
        Sanctum::actingAs($manager);

        $this->putJson('/api/v1/studysmart/admin/site-settings', ['settings' => ['site.tagline' => 'Audited tagline']])->assertOk();
        $log = AuditLog::query()->where('action', 'site_setting.updated')->firstOrFail();

        $this->assertSame($manager->id, $log->actor_id);
        $this->assertSame(['site.tagline' => $log->changes['site.tagline']], $log->changes);
        $this->assertSame('Audited tagline', $log->changes['site.tagline'][1]);

        $secret = \App\Services\StudySmart\Audit\AuditLogger::record($manager, 'test.secret', null, ['password' => ['old', 'new']]);
        $this->assertSame(['[redacted]', '[redacted]'], $secret->changes['password']);
    }

    public function test_student_profile_stores_semester_goals_and_target(): void
    {
        $student = $this->user('student');
        $this->actingAs($student, 'web');

        $this->withHeaders(['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest'])
            ->put('/studysmart/profile', [
                'name' => 'Asha', 'timezone' => 'UTC', 'semester' => 3, 'weekly_target_hours' => 12.5,
                'goals' => 'Pass DSA with a B', 'preferred_resource_type' => 'video',
            ])->assertRedirect();

        $profile = StudentProfile::query()->where('user_id', $student->id)->firstOrFail();
        $this->assertSame(3, $profile->semester);
        $this->assertSame(750, $profile->weekly_target_minutes);
        $this->assertSame('video', $profile->preferred_resource_type);
    }

    public function test_notifications_store_per_student_and_track_unread(): void
    {
        $student = $this->user('student');
        AppNotification::query()->create(['user_id' => $student->id, 'type' => 'deadline', 'title' => 'Essay due tomorrow']);
        AppNotification::query()->create(['user_id' => $student->id, 'type' => 'plan', 'title' => 'Plan updated', 'read_at' => now()]);

        $this->assertSame(1, AppNotification::query()->where('user_id', $student->id)->unread()->count());
    }
}
