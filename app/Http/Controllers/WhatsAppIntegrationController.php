<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use Inertia\Response;

/**
 * Guide to connect the WhatsApp Cloud API, with the state of the local
 * configuration. Only says whether each credential is filled, never its value.
 */
class WhatsAppIntegrationController extends Controller
{
    /**
     * Credentials the Cloud API driver needs, by config key under services.whatsapp.
     *
     * @var array<string, string>
     */
    private const array CREDENTIALS = [
        'access_token' => 'WHATSAPP_ACCESS_TOKEN',
        'phone_number_id' => 'WHATSAPP_PHONE_NUMBER_ID',
        'business_account_id' => 'WHATSAPP_BUSINESS_ACCOUNT_ID',
        'app_secret' => 'WHATSAPP_APP_SECRET',
        'verify_token' => 'WHATSAPP_VERIFY_TOKEN',
    ];

    /**
     * Webhook fields handled by the processing job (ProcessWebhookEvent).
     *
     * @var list<string>
     */
    private const array SUBSCRIBED_FIELDS = [
        'messages',
        'message_template_status_update',
        'template_category_update',
    ];

    /**
     * Show the guide and the configuration checklist.
     */
    public function __invoke(): Response
    {
        $checks = [];

        foreach (self::CREDENTIALS as $key => $variable) {
            $checks[] = [
                'variable' => $variable,
                'configured' => filled(config("services.whatsapp.{$key}")),
            ];
        }

        return Inertia::render('integration/WhatsApp', [
            'driver' => (string) config('services.whatsapp.driver'),
            'graphVersion' => (string) config('services.whatsapp.graph_version'),
            'webhookUrl' => route('webhooks.whatsapp.verify'),
            'publicUrlBase' => url('/c'),
            'subscribedFields' => self::SUBSCRIBED_FIELDS,
            'checks' => $checks,
        ]);
    }
}
