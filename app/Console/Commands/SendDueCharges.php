<?php

namespace App\Console\Commands;

use App\Jobs\SendCharge;
use App\Models\Charge;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

#[Signature('charges:send-due')]
#[Description('Queue the send of every pending charge scheduled for now or earlier, the late ones included')]
class SendDueCharges extends Command
{
    /**
     * Execute the console command. It runs hourly and sends whatever is due,
     * so a missed run is caught up by the next one (RN15, D8).
     */
    public function handle(): int
    {
        $queued = 0;

        Charge::query()->dueForSending()->lazyById()->each(function (Charge $charge) use (&$queued): void {
            SendCharge::dispatch($charge);
            $queued++;
        });

        Log::info('Due charges queued for sending', ['queued' => $queued, 'ran_at' => now()->toIso8601String()]);

        $this->components->info("Cobranças enfileiradas para envio: {$queued}.");

        return self::SUCCESS;
    }
}
