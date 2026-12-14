<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('scheduler:heartbeat')]
#[Description('Log that the scheduler ran, to verify the scheduler in each environment')]
class SchedulerHeartbeat extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        Log::info('Scheduler heartbeat', ['ran_at' => now()->toIso8601String()]);

        $this->components->info('Heartbeat registrado.');

        return self::SUCCESS;
    }
}
