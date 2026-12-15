<?php

namespace App\Http\Controllers\Settings;

use App\Enums\WebhookEventStatus;
use App\Http\Controllers\Controller;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only log of the webhooks received from Meta, kept for 30 days (D6),
 * to debug the real webhooks. It has no actions.
 */
class WebhookEventController extends Controller
{
    /**
     * Events shown per page.
     */
    public const int PER_PAGE = 25;

    /**
     * List the events, newest first, optionally filtered by status (?status=).
     */
    public function index(Request $request): Response
    {
        $status = WebhookEventStatus::tryFrom($request->string('status')->value());

        $events = WebhookEvent::query()
            ->when($status, fn ($query, WebhookEventStatus $status) => $query->ofStatus($status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'type', 'processed_at', 'error', 'created_at'])
            ->withQueryString()
            ->through(fn (WebhookEvent $event): array => $this->summary($event));

        return Inertia::render('settings/webhooks/Index', [
            'events' => $events,
            'filters' => ['status' => $status?->value],
            'statusOptions' => WebhookEventStatus::options(),
        ]);
    }

    /**
     * Show an event with its raw payload and error.
     */
    public function show(WebhookEvent $webhookEvent): Response
    {
        return Inertia::render('settings/webhooks/Show', [
            'event' => [
                ...$this->summary($webhookEvent),
                'type' => $webhookEvent->type,
                'processed_at' => $webhookEvent->processed_at?->toIso8601String(),
                'error' => $webhookEvent->error,
                'payload' => $webhookEvent->payload,
            ],
        ]);
    }

    /**
     * @return array{id: int, type_label: string, status: array{value: string, label: string}, received_at: string|null}
     */
    private function summary(WebhookEvent $event): array
    {
        $status = $event->status();

        return [
            'id' => $event->id,
            'type_label' => $event->typeLabel(),
            'status' => ['value' => $status->value, 'label' => $status->label()],
            'received_at' => $event->created_at?->toIso8601String(),
        ];
    }
}
