<?php

use App\Models\WebhookEvent;
use App\Models\WhatsAppApiRequest;
use Illuminate\Support\Facades\Schedule;

// Hourly within business hours in the display timezone (D8). The restriction is in
// the cron expression, which Laravel Cloud reads to wake the environment.
Schedule::command('charges:send-due')
    ->cron('0 9-18 * * *')
    ->timezone((string) config('app.display_timezone'))
    ->withoutOverlapping()
    ->runInBackground();

// Prune the webhook and Cloud API request logs daily (D6), at the first run of the day to keep the environment asleep at night.
Schedule::command('model:prune', ['--model' => [WebhookEvent::class, WhatsAppApiRequest::class]])
    ->dailyAt('09:00')
    ->timezone((string) config('app.display_timezone'));
