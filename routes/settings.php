<?php

use App\Http\Controllers\Settings\SecurityController;
use App\Http\Controllers\Settings\SettingsController;
use App\Http\Controllers\Settings\WebhookEventController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('settings', [SettingsController::class, 'edit'])->name('settings.index');
    Route::put('settings', [SettingsController::class, 'update'])->name('settings.update');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::put('settings/password', [SecurityController::class, 'update'])
        ->middleware('throttle:6,1')
        ->name('user-password.update');

    // Read-only log of the webhooks received from Meta (D6).
    Route::get('settings/webhooks', [WebhookEventController::class, 'index'])->name('webhook-events.index');
    Route::get('settings/webhooks/{webhookEvent}', [WebhookEventController::class, 'show'])->name('webhook-events.show');
});
