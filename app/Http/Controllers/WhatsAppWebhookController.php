<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWebhookEvent;
use App\Models\WebhookEvent;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\Response as HttpStatus;

/**
 * The WhatsApp webhook endpoint: Meta's subscription check and the signed
 * notifications, recorded raw and processed in the queue.
 */
class WhatsAppWebhookController extends Controller
{
    /**
     * Answer Meta's subscription check with the challenge when the verify token matches.
     * PHP turns the dots of "hub.mode" and the like into underscores.
     */
    public function verify(Request $request): Response
    {
        $verifyToken = (string) config('services.whatsapp.verify_token');

        abort_unless(
            $verifyToken !== ''
                && $request->query('hub_mode') === 'subscribe'
                && hash_equals($verifyToken, (string) $request->query('hub_verify_token')),
            HttpStatus::HTTP_FORBIDDEN,
        );

        return response((string) $request->query('hub_challenge'), HttpStatus::HTTP_OK, ['Content-Type' => 'text/plain']);
    }

    /**
     * Record a notification (its signature already checked) and answer at once;
     * it is processed in the queue.
     */
    public function receive(Request $request): Response
    {
        $event = WebhookEvent::record((array) $request->json()->all());

        ProcessWebhookEvent::dispatch($event);

        return response()->noContent(HttpStatus::HTTP_OK);
    }
}
