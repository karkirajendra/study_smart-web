<?php

use Illuminate\Support\Facades\Schedule;

/*
| Scheduled StudySmart jobs. Run `php artisan schedule:run` every minute from cron, and a queue worker
| (`php artisan queue:work`) so queued emails are sent.
*/
Schedule::command('studysmart:send-reminders')->everyFifteenMinutes()->withoutOverlapping();
