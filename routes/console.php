<?php

use Illuminate\Support\Facades\Schedule;

// Hourly within business hours in the display timezone (D8). The restriction is in
// the cron expression, which Laravel Cloud reads to wake the environment.
Schedule::command('charges:send-due')
    ->cron('0 9-18 * * *')
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->runInBackground();
