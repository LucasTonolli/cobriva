<?php

namespace App\Jobs;

use App\Enums\MessageTemplateStatus;
use App\Models\Charge;
use App\Models\MessageTemplate;
use App\Support\TemplateBody;
use App\Support\WhatsApp\TemplateMessage;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\MaxExceptions;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Send a charge to its contact with the active template, recording the attempt.
 *
 * A charge is sent at most once per attempt: the job holds a lock per charge
 * and checks again, inside it, that the charge is still waiting for this send.
 * Transient failures are retried a few times; permanent ones fail at once (D9).
 */
#[Tries(self::MAX_ATTEMPTS)]
#[MaxExceptions(1)]
class SendCharge implements ShouldQueue
{
    use Queueable;

    /**
     * Attempts of a send before a transient failure is recorded (D9).
     */
    public const int MAX_ATTEMPTS = 3;

    /**
     * Seconds to wait before each new attempt after a transient failure.
     *
     * @var list<int>
     */
    public const array BACKOFF = [30, 120];

    /**
     * Error code of an attempt made without an approved active template (RN12).
     */
    public const string NO_ACTIVE_TEMPLATE = 'no_active_template';

    /**
     * Seconds the lock of a charge is held at most.
     */
    private const int LOCK_SECONDS = 120;

    /**
     * @param  int|null  $replacingDispatchId  The failed attempt this send replaces (RN08), or null for the scheduled send.
     */
    public function __construct(
        public Charge $charge,
        public ?int $replacingDispatchId = null,
    ) {}

    /**
     * Execute the job.
     */
    public function handle(WhatsAppGateway $gateway): void
    {
        Cache::lock($this->lockKey(), self::LOCK_SECONDS)->get(function () use ($gateway): void {
            $charge = $this->chargeAwaitingThisSend();

            if ($charge !== null) {
                $this->send($charge, $gateway);
            }
        });
    }

    /**
     * Record the failure of an unexpected error, so the charge can be sent again (RN08).
     */
    public function failed(?Throwable $exception): void
    {
        Cache::lock($this->lockKey(), self::LOCK_SECONDS)->get(function () use ($exception): void {
            $charge = $this->chargeAwaitingThisSend();

            $charge?->recordFailure(MessageTemplate::active(), 'unexpected_error', $exception?->getMessage() ?? __('Unexpected error.'));
        });
    }

    private function send(Charge $charge, WhatsAppGateway $gateway): void
    {
        $template = MessageTemplate::active();

        if ($template === null || $template->status !== MessageTemplateStatus::Approved) {
            $charge->recordFailure($template, self::NO_ACTIVE_TEMPLATE, __('There is no approved active template.'));

            return;
        }

        try {
            $sent = $gateway->sendTemplate(new TemplateMessage(
                to: $charge->contact->phone,
                templateName: $template->name,
                bodyParameters: (new TemplateBody($template->body))->parameters($charge->messageVariables()),
                buttonUrlParameter: $charge->public_token,
            ));
        } catch (WhatsAppException $exception) {
            if ($exception->isTransient() && $this->attempts() < self::MAX_ATTEMPTS) {
                Log::warning('Charge send failed, retrying', ['charge' => $charge->id, 'attempt' => $this->attempts()]);

                $this->release(self::BACKOFF[min($this->attempts(), count(self::BACKOFF)) - 1]);

                return;
            }

            $charge->recordFailure(
                $template,
                (string) ($exception->errorCode ?? $exception->httpStatus ?? 'connection_error'),
                $exception->getMessage(),
            );

            return;
        }

        $charge->recordSent($template, $sent->wamid);
    }

    /**
     * Load the charge again and return it only if it still waits for this send:
     * pending, and its latest attempt is the one this send replaces (none for
     * the scheduled send). Otherwise another job already took care of it.
     */
    private function chargeAwaitingThisSend(): ?Charge
    {
        $charge = Charge::query()->with(['contact', 'latestDispatch'])->find($this->charge->id);

        if ($charge === null || ! $charge->isPending() || $charge->latestDispatch?->id !== $this->replacingDispatchId) {
            return null;
        }

        return $charge;
    }

    private function lockKey(): string
    {
        return "charges:{$this->charge->id}:send";
    }
}
