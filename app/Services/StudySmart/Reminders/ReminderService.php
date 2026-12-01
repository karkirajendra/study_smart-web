<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Reminders;

use App\Models\StudySmart\AcademicTask;
use App\Models\StudySmart\FlashcardState;
use App\Models\StudySmart\StudentProfile;
use App\Models\User;
use App\Services\StudySmart\Mail\EmailTemplates;
use App\Services\StudySmart\Notifications\Notifier;
use App\Services\StudySmart\StudyPlanService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Log;

/**
 * Daily nudges, each in the student's own time zone and each sent at most once per event:
 *  - the day's plan, at the student's chosen reminder time (also emailed);
 *  - tasks due tomorrow;
 *  - flashcards that are overdue.
 * Runs every 15 minutes from the scheduler, so the reminder window is 30 minutes wide.
 */
final class ReminderService
{
    public function __construct(private readonly StudyPlanService $plans)
    {
    }

    /** @return int number of students who received something */
    public function run(CarbonImmutable $utcNow): int
    {
        $notified = 0;
        StudentProfile::query()->where('reminders_enabled', true)->with('user')->chunkById(200, function ($profiles) use ($utcNow, &$notified) {
            foreach ($profiles as $profile) {
                if ($profile->user && $profile->user->role === User::ROLE_STUDENT && $this->forUser($profile, $utcNow)) {
                    $notified++;
                }
            }
        });

        return $notified;
    }

    private function forUser(StudentProfile $profile, CarbonImmutable $utcNow): bool
    {
        $user = $profile->user;
        $local = $utcNow->setTimezone($user->timezone ?? 'UTC');
        $date = $local->toDateString();
        $sent = false;

        $due = CarbonImmutable::parse($date.' '.$profile->reminder_time, $user->timezone ?? 'UTC');
        $inWindow = $local >= $due && $local < $due->addMinutes(30);
        if ($inWindow && $user->hasVerifiedEmail()) {
            $sent = $this->dailyPlan($user, $date) || $sent;
        }

        $sent = $this->deadlinesTomorrow($user, $date) || $sent;
        $sent = $this->overdueCards($user, $date) || $sent;

        return $sent;
    }

    private function dailyPlan(User $user, string $date): bool
    {
        $plan = $this->plans->generate($user, $date)->load('items');
        $minutes = (int) $plan->items->sum('planned_minutes');
        $count = $plan->items->count();

        $created = Notifier::notify(
            $user,
            'daily_plan',
            "Your plan for {$date}",
            "{$count} items, {$minutes} minutes planned.",
            ['date' => $date],
            'daily_plan:'.$date,
        );
        if ($created === null) {
            return false; // already reminded today
        }

        EmailTemplates::send('plan.ready', (string) $user->email, [
            'name' => $user->name,
            'date' => $date,
            'item_count' => $count,
            'minutes' => $minutes,
        ]);

        return true;
    }

    private function deadlinesTomorrow(User $user, string $date): bool
    {
        $tomorrow = CarbonImmutable::parse($date)->addDay()->toDateString();
        $tasks = AcademicTask::query()->where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])->whereDate('deadline', $tomorrow)->get();

        $sent = false;
        foreach ($tasks as $task) {
            $sent = Notifier::notify($user, 'deadline', "'{$task->title}' is due tomorrow", "{$task->remaining_minutes} minutes of work left.", ['task_id' => $task->id], "deadline:{$task->id}:{$tomorrow}") !== null || $sent;
        }

        return $sent;
    }

    private function overdueCards(User $user, string $date): bool
    {
        $overdue = FlashcardState::query()->where('user_id', $user->id)->where('next_review_date', '<', $date)->count();
        if ($overdue === 0) {
            return false;
        }

        return Notifier::notify($user, 'review_backlog', "{$overdue} flashcard(s) are overdue", 'Reviewing them now keeps the schedule accurate.', ['count' => $overdue], "backlog:{$date}") !== null;
    }
}
