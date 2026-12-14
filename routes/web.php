<?php

use Illuminate\Support\Facades\Route;

Route::redirect('/', '/charges')->name('home');

Route::middleware('auth')->group(function () {
    Route::inertia('charges', 'charges/Index')->name('charges.index');
    Route::inertia('contacts', 'contacts/Index')->name('contacts.index');
    Route::inertia('templates', 'templates/Index')->name('templates.index');
    Route::inertia('inbox', 'inbox/Index')->name('inbox.index');
});

require __DIR__.'/settings.php';
