<?php

namespace App\Jobs;

use App\Enums\ChargeDispatchStatus;
use App\Models\ChargeDispatch;
use App\Models\InboundMessage;
use App\Models\MessageTemplate;
use App\Models\WebhookEvent;
use App\Support\WhatsApp\TemplateStatus;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Process a webhook received from Meta: message statuses update the send
 * attempts, received messages go to the inbox, and template statuses and
 * categories update the templates (RN14).
 *
 * Processing is idempotent, so a webhook Meta sends again changes nothing.
 */
class ProcessWebhookEvent implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
    public function __construct(public WebhookEvent $event) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            DB::transaction(function (): void {
                foreach ($this->event->changes() as $change) {
                    match ($change['field']) {
                        'messages' => $this->applyMessages($change['value']),
                        'message_template_status_update' => $this->applyTemplateStatus($change['value']),
                        'template_category_update' => $this->applyTemplateCategory($change['value']),
                        default => null,
                    };
                }
            });
        } catch (Throwable $exception) {
            $this->event->forceFill(['error' => $exception->getMessage()])->save();

            throw $exception;
        }

        $this->event->forceFill(['processed_at' => now(), 'error' => null])->save();
    }

    /**
     * Apply a "messages" change: the statuses of sent messages and the messages received.
     *
     * @param  array<string, mixed>  $value
     */
    private function applyMessages(array $value): void
    {
        $this->applyMessageStatuses($value);

        foreach ((array) ($value['messages'] ?? []) as $message) {
            if (is_array($message)) {
                InboundMessage::recordFromMeta($message);
            }
        }
    }

    /**
     * Update the send attempts with the statuses of their messages, found by wamid.
     *
     * @param  array<string, mixed>  $value
     */
    private function applyMessageStatuses(array $value): void
    {
        foreach ((array) ($value['statuses'] ?? []) as $metaStatus) {
            $status = ChargeDispatchStatus::fromMeta((string) ($metaStatus['status'] ?? ''));

            if ($status === null) {
                Log::warning('Unknown WhatsApp message status', ['status' => $metaStatus['status'] ?? null]);

                continue;
            }

            $dispatch = ChargeDispatch::query()->where('wamid', (string) ($metaStatus['id'] ?? ''))->first();

            if ($dispatch === null) {
                Log::info('WhatsApp status for an unknown message', ['wamid' => $metaStatus['id'] ?? null]);

                continue;
            }

            $error = (array) ($metaStatus['errors'][0] ?? []);

            $dispatch->applyMetaStatus(
                $status,
                CarbonImmutable::createFromTimestamp((int) ($metaStatus['timestamp'] ?? now()->getTimestamp())),
                isset($error['code']) ? (string) $error['code'] : null,
                isset($error['message']) || isset($error['title']) ? (string) ($error['message'] ?? $error['title']) : null,
            );
        }
    }

    /**
     * Update the status of a template: approved, rejected with its reason, or paused.
     *
     * @param  array<string, mixed>  $value
     */
    private function applyTemplateStatus(array $value): void
    {
        $template = $this->templateOf($value);
        $reason = $value['reason'] ?? null;

        $template?->applyMetaStatus(new TemplateStatus(
            id: (string) $template->meta_template_id,
            status: (string) ($value['event'] ?? ''),
            rejectionReason: is_string($reason) && strtoupper($reason) !== 'NONE' ? $reason : null,
        ));
    }

    /**
     * Update the category Meta moved a template to.
     *
     * @param  array<string, mixed>  $value
     */
    private function applyTemplateCategory(array $value): void
    {
        $category = $value['new_category'] ?? null;

        if (is_string($category) && $category !== '') {
            $this->templateOf($value)?->applyMetaCategory($category);
        }
    }

    /**
     * Find the template a notification is about, by its id on Meta.
     *
     * @param  array<string, mixed>  $value
     */
    private function templateOf(array $value): ?MessageTemplate
    {
        $template = MessageTemplate::query()
            ->where('meta_template_id', (string) ($value['message_template_id'] ?? ''))
            ->first();

        if ($template === null) {
            Log::info('WhatsApp notification for an unknown template', ['template' => $value['message_template_id'] ?? null]);
        }

        return $template;
    }
}
