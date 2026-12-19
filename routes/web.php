<?php

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\MessageTemplateController;
use App\Http\Controllers\PublicChargeController;
use App\Http\Controllers\TestWhatsAppConnectionController;
use App\Http\Controllers\WebhookEventController;
use App\Http\Controllers\WhatsAppApiRequestController;
use App\Http\Controllers\WhatsAppIntegrationController;
use App\Http\Controllers\WhatsAppWebhookController;
use App\Http\Middleware\PreventIndexing;
use App\Http\Middleware\VerifyWhatsAppSignature;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/charges')->name('home');

// Public page of a charge, outside the login (RN18, RN19).
Route::get('c/{token}', PublicChargeController::class)
    ->middleware([PreventIndexing::class, 'throttle:public-charge'])
    ->name('public-charges.show');

// Privacy policy, linked from the footer of every page.
Route::inertia('privacy', 'public/Privacy')->name('privacy');

// WhatsApp webhooks: Meta's subscription check and the signed notifications.
Route::get('webhooks/whatsapp', [WhatsAppWebhookController::class, 'verify'])->name('webhooks.whatsapp.verify');
Route::post('webhooks/whatsapp', [WhatsAppWebhookController::class, 'receive'])
    ->middleware(VerifyWhatsAppSignature::class)
    ->name('webhooks.whatsapp.receive');

Route::middleware('auth')->group(function () {
    Route::resource('charges', ChargeController::class)->except(['destroy']);
    Route::patch('charges/{charge}/pay', [ChargeController::class, 'pay'])->name('charges.pay');
    Route::patch('charges/{charge}/cancel', [ChargeController::class, 'cancel'])->name('charges.cancel');
    Route::post('charges/{charge}/resend', [ChargeController::class, 'resend'])->name('charges.resend');
    Route::post('charges/{charge}/send-now', [ChargeController::class, 'sendNow'])->name('charges.send-now');
    Route::resource('contacts', ContactController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('contacts/{contact}/restore', [ContactController::class, 'restore'])
        ->withTrashed()
        ->name('contacts.restore');
    Route::resource('templates', MessageTemplateController::class)->only(['index', 'store', 'update']);
    Route::post('templates/{template}/submit', [MessageTemplateController::class, 'submit'])->name('templates.submit');
    Route::post('templates/{template}/refresh-status', [MessageTemplateController::class, 'refreshStatus'])
        ->name('templates.refresh-status');
    Route::patch('templates/{template}/activate', [MessageTemplateController::class, 'activate'])->name('templates.activate');
    Route::get('inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::get('inbox/contacts/{contact}', [InboxController::class, 'contact'])
        ->withTrashed()
        ->name('inbox.contact');
    Route::get('inbox/unregistered/{phone}', [InboxController::class, 'unregistered'])
        ->whereNumber('phone')
        ->name('inbox.unregistered');

    // Read-only log of the webhooks received from Meta (D6).
    Route::get('webhook-events', [WebhookEventController::class, 'index'])->name('webhook-events.index');
    Route::get('webhook-events/{webhookEvent}', [WebhookEventController::class, 'show'])->name('webhook-events.show');

    // Guide to connect the WhatsApp Cloud API, with the configuration checklist.
    Route::get('integration/whatsapp', WhatsAppIntegrationController::class)->name('integration.whatsapp');
    Route::post('integration/whatsapp/test', TestWhatsAppConnectionController::class)
        ->middleware('throttle:6,1')
        ->name('integration.whatsapp.test');

    // Read-only log of the requests sent to the Cloud API (D6).
    Route::get('whatsapp-requests', [WhatsAppApiRequestController::class, 'index'])->name('whatsapp-requests.index');
    Route::get('whatsapp-requests/{whatsappApiRequest}', [WhatsAppApiRequestController::class, 'show'])->name('whatsapp-requests.show');
});

require __DIR__.'/settings.php';
