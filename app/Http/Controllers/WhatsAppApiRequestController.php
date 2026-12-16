<?php

namespace App\Http\Controllers;

use App\Enums\WhatsAppApiRequestStatus;
use App\Models\WhatsAppApiRequest;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Read-only log of the requests sent to the WhatsApp Cloud API, kept for
 * 30 days (D6), to debug the real integration. It has no actions.
 */
class WhatsAppApiRequestController extends Controller
{
    /**
     * Requests shown per page.
     */
    public const int PER_PAGE = 25;

    /**
     * List the requests, newest first, optionally filtered by outcome (?status=).
     */
    public function index(Request $request): Response
    {
        $status = WhatsAppApiRequestStatus::tryFrom($request->string('status')->value());

        $requests = WhatsAppApiRequest::query()
            ->when($status, fn ($query, WhatsAppApiRequestStatus $status) => $query->ofStatus($status))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['id', 'operation', 'method', 'endpoint', 'status_code', 'duration_ms', 'created_at'])
            ->withQueryString()
            ->through(fn (WhatsAppApiRequest $apiRequest): array => $this->summary($apiRequest));

        return Inertia::render('whatsapp-requests/Index', [
            'requests' => $requests,
            'filters' => ['status' => $status?->value],
            'statusOptions' => WhatsAppApiRequestStatus::options(),
        ]);
    }

    /**
     * Show a request with its bodies and error.
     */
    public function show(WhatsAppApiRequest $whatsappApiRequest): Response
    {
        return Inertia::render('whatsapp-requests/Show', [
            'request' => [
                ...$this->summary($whatsappApiRequest),
                'operation' => $whatsappApiRequest->operation,
                'error' => $whatsappApiRequest->error,
                'request_body' => $whatsappApiRequest->request_body,
                'response_body' => $whatsappApiRequest->response_body,
            ],
        ]);
    }

    /**
     * @return array{id: int, operation_label: string, method: string, endpoint: string, status_code: int|null, duration_ms: int, status: array{value: string, label: string}, sent_at: string|null}
     */
    private function summary(WhatsAppApiRequest $apiRequest): array
    {
        $status = $apiRequest->status();

        return [
            'id' => $apiRequest->id,
            'operation_label' => $apiRequest->operationLabel(),
            'method' => $apiRequest->method,
            'endpoint' => $apiRequest->endpoint,
            'status_code' => $apiRequest->status_code,
            'duration_ms' => $apiRequest->duration_ms,
            'status' => ['value' => $status->value, 'label' => $status->label()],
            'sent_at' => $apiRequest->created_at?->toIso8601String(),
        ];
    }
}
