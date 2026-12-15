<?php

use App\Http\Controllers\ContactController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/charges')->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('charges', 'charges/Index')->name('charges.index');
    Route::resource('contacts', ContactController::class)->only(['index', 'store', 'update', 'destroy']);
    Route::patch('contacts/{contact}/restore', [ContactController::class, 'restore'])
        ->withTrashed()
        ->name('contacts.restore');
    Route::inertia('templates', 'templates/Index')->name('templates.index');
    Route::inertia('inbox', 'inbox/Index')->name('inbox.index');
});

require __DIR__.'/settings.php';
