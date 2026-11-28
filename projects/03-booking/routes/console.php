<?php

use Illuminate\Support\Facades\Schedule;

// Every evening at 18:00, send reminders for tomorrow's appointments.
// On the server, a single cron line runs the scheduler (see Chapter 10):
//   * * * * * cd /project && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('appointments:send-reminders')->dailyAt('18:00');
