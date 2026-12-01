<?php

declare(strict_types=1);

namespace App\Console\Commands\StudySmart;

use App\Services\StudySmart\Reminders\ReminderService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class SendStudyReminders extends Command
{
    protected $signature = 'studysmart:send-reminders';

    protected $description = 'Send daily plan, deadline and review reminders to students in their own time zone.';

    public function handle(ReminderService $reminders): int
    {
        $count = $reminders->run(CarbonImmutable::now('UTC'));
        $this->info("Reminders sent to {$count} student(s).");

        return self::SUCCESS;
    }
}
