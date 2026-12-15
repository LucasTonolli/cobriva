<?php

use App\Http\Controllers\ChargeController;
use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/charges')->name('home');

Route::middleware('auth')->group(function () {
    Route::resource('charges', ChargeController::class)->except(['destroy']);
    Route::patch('charges/{charge}/pay', [ChargeController::class, 'pay'])->name('charges.pay');
    Route::patch('charges/{charge}/cancel', [ChargeController::class, 'cancel'])->name('charges.cancel');
    Route::resource('contacts', ContactController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('contacts/{contact}/restore', [ContactController::class, 'restore'])
        ->withTrashed()
        ->name('contacts.restore');
    Route::inertia('templates', 'templates/Index')->name('templates.index');
    Route::inertia('inbox', 'inbox/Index')->name('inbox.index');
});

require __DIR__.'/settings.php';
