<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Jobs\StudySmart\SendTemplateMail;
use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\AppNotification;
use App\Models\StudySmart\MailLog;
use App\Models\StudySmart\StudentProfile;
use App\Models\User;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Services\StudySmart\Reminders\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartPhaseTwoTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Mail::fake();
    }

    private function inertia(): array
    {
        return ['X-Inertia' => 'true', 'X-Requested-With' => 'XMLHttpRequest', 'X-Inertia-Version' => (string) (new \App\Http\Middleware\HandleInertiaRequests())->version(\Illuminate\Http\Request::create('/'))];
    }

    private function student(string $tz = 'UTC', string $time = '08:00:00', bool $reminders = true): User
    {
        static $n = 0;
        $user = User::query()->create(['name' => 'Asha', 'email' => 'asha'.(++$n).'@example.test', 'password' => 'x', 'role' => 'student', 'timezone' => $tz]);
        $user->forceFill(['email_verified_at' => now()])->save();
        StudentProfile::query()->create(['user_id' => $user->id, 'reminders_enabled' => $reminders, 'reminder_time' => $time, 'weekly_target_minutes' => 600]);

        return $user->fresh();
    }

    public function test_emails_are_logged_and_sent_by_a_queued_job(): void
    {
        $user = $this->student();
        EmailTemplates::send('auth.password_changed', (string) $user->email, ['name' => 'Asha', 'changed_at' => 'now'], $user->id);

        // The test queue runs synchronously, so the job has already executed.
        $log = MailLog::query()->firstOrFail();
        $this->assertSame(MailLog::SENT, $log->status);
        $this->assertSame(1, $log->attempts);
        $this->assertNotNull($log->sent_at);
        Mail::assertSent(\App\Mail\StudySmart\StudySmartTemplateMail::class, fn ($m) => $m->hasTo($user->email));
    }

    public function test_a_failing_send_is_marked_failed_with_the_error(): void
    {
        $log = MailLog::query()->create(['template_key' => 'auth.password_changed', 'recipient' => 'x@example.test', 'status' => 'queued']);
        (new SendTemplateMail($log->id, 'auth.password_changed', 'x@example.test', ['name' => 'X', 'changed_at' => 'now']))
            ->failed(new \RuntimeException('SMTP refused'));

        $log->refresh();
        $this->assertSame(MailLog::FAILED, $log->status);
        $this->assertStringContainsString('SMTP refused', $log->error);
    }

    public function test_daily_reminder_fires_at_the_students_local_time_and_only_once(): void
    {
        // 08:10 in Kathmandu (UTC+5:45) is 02:25 UTC.
        $student = $this->student('Asia/Kathmandu', '08:00:00');
        $service = app(ReminderService::class);

        $this->assertSame(0, $service->run(CarbonImmutable::parse('2026-12-01 01:00:00', 'UTC')), 'before the reminder time');
        $this->assertSame(1, $service->run(CarbonImmutable::parse('2026-12-01 02:25:00', 'UTC')));
        $this->assertSame(0, $service->run(CarbonImmutable::parse('2026-12-01 02:40:00', 'UTC')), 'not twice in the same day');

        $this->assertSame(1, AppNotification::query()->where('user_id', $student->id)->where('type', 'daily_plan')->count());
        Mail::assertSent(\App\Mail\StudySmart\StudySmartTemplateMail::class, 1);
    }

    public function test_deadline_tomorrow_and_overdue_cards_create_notifications_once(): void
    {
        $student = $this->student('UTC', '23:00:00');
        AcademicTask::query()->create(['user_id' => $student->id, 'title' => 'Essay', 'kind' => 'assignment', 'deadline' => '2026-12-02', 'remaining_minutes' => 90, 'status' => 'pending']);

        app(ReminderService::class)->run(CarbonImmutable::parse('2026-12-01 10:00:00', 'UTC'));
        app(ReminderService::class)->run(CarbonImmutable::parse('2026-12-01 10:15:00', 'UTC'));

        $this->assertSame(1, AppNotification::query()->where('type', 'deadline')->count());
    }

    public function test_reminders_respect_opt_out(): void
    {
        $this->student('UTC', '08:00:00', false);
        $this->assertSame(0, app(ReminderService::class)->run(CarbonImmutable::parse('2026-12-01 08:05:00', 'UTC')));
        $this->assertSame(0, AppNotification::query()->count());
    }

    public function test_notification_feed_counts_and_marks_read(): void
    {
        $student = $this->student();
        $this->actingAs($student, 'web');
        $first = AppNotification::query()->create(['user_id' => $student->id, 'type' => 'plan', 'title' => 'One']);
        AppNotification::query()->create(['user_id' => $student->id, 'type' => 'plan', 'title' => 'Two']);

        $this->withHeaders($this->inertia())
            ->get('/studysmart/notifications')->assertOk();

        $this->withHeaders($this->inertia())
            ->post("/studysmart/notifications/{$first->id}/read")->assertRedirect();
        $this->assertSame(1, AppNotification::query()->where('user_id', $student->id)->unread()->count());

        $this->withHeaders($this->inertia())
            ->post('/studysmart/notifications/read-all')->assertRedirect();
        $this->assertSame(0, AppNotification::query()->where('user_id', $student->id)->unread()->count());
    }

    public function test_mail_log_is_visible_to_administrators_only(): void
    {
        MailLog::query()->create(['template_key' => 'plan.ready', 'recipient' => 'a@example.test', 'status' => 'failed', 'error' => 'boom']);

        Sanctum::actingAs(User::query()->create(['name' => 'C', 'email' => 'c@example.test', 'password' => 'x', 'role' => 'content_manager']));
        $this->getJson('/api/v1/studysmart/admin/mail-logs')->assertForbidden();

        Sanctum::actingAs(User::query()->create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'x', 'role' => 'admin']));
        $this->getJson('/api/v1/studysmart/admin/mail-logs?status=failed')->assertOk()
            ->assertJsonPath('data.0.error', 'boom');
    }
}
