<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Log;

test('logs that the scheduler ran', function () {
    $this->travelTo('2026-12-14 12:00:00');
    Log::spy();

    $this->artisan('scheduler:heartbeat')->assertSuccessful();

    Log::shouldHaveReceived('info')
        ->once()
        ->with('Scheduler heartbeat', ['ran_at' => '2026-12-14T12:00:00+00:00']);
});

test('the heartbeat is scheduled every hour', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($event) => str_contains($event->command, 'scheduler:heartbeat'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('0 * * * *')
        ->and($event->withoutOverlapping)->toBeTrue();
});
