<?php

namespace App\Http\Controllers;

use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use InvalidArgumentException;

/**
 * Check the Cloud API credentials by reading the configured number and
 * WhatsApp Business account. It never sends a message.
 */
class TestWhatsAppConnectionController extends Controller
{
    /**
     * Run the check and go back to the integration page with the result.
     */
    public function __invoke(): RedirectResponse
    {
        if (config('services.whatsapp.driver') !== 'cloud') {
            return $this->finish('warn', __('Test mode is on: there is no connection to test.'));
        }

        try {
            // Resolved here: the Cloud API gateway refuses to build without credentials.
            $check = app(WhatsAppGateway::class)->checkConnection();
        } catch (InvalidArgumentException) {
            return $this->finish('error', __('Fill in the missing credentials before testing the connection.'));
        } catch (WhatsAppException $exception) {
            return $this->finish('error', __('The connection test failed: :message', ['message' => $exception->getMessage()]));
        }

        Inertia::flash('connectionCheck', [
            'display_phone_number' => $check->displayPhoneNumber,
            'verified_name' => $check->verifiedName,
            'quality_rating' => $check->qualityRating,
            'business_account_name' => $check->businessAccountName,
        ]);

        return $this->finish('success', __('Connection to the Cloud API working.'));
    }

    /**
     * Go back to the integration page with a toast.
     *
     * @param  'success'|'warn'|'error'  $type
     */
    private function finish(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return to_route('integration.whatsapp');
    }
}
