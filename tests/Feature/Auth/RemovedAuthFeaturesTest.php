<?php

use App\Models\User;

test('out of scope authentication pages are not available', function (string $method, string $uri) {
    $this->json($method, $uri)->assertNotFound();
})->with([
    'registration page' => ['GET', '/register'],
    'registration' => ['POST', '/register'],
    'password reset request page' => ['GET', '/forgot-password'],
    'password reset request' => ['POST', '/forgot-password'],
    'password reset page' => ['GET', '/reset-password/token'],
    'password reset' => ['POST', '/reset-password'],
    'email verification notice' => ['GET', '/email/verify'],
    'passkey login options' => ['GET', '/passkeys/login/options'],
    'passkey well-known endpoints' => ['GET', '/.well-known/passkey-endpoints'],
]);

test('out of scope settings pages are not available', function (string $method, string $uri) {
    $this->actingAs(User::factory()->create())
        ->json($method, $uri)
        ->assertNotFound();
})->with([
    'profile page' => ['GET', '/settings/profile'],
    'profile update' => ['PATCH', '/settings/profile'],
    'account deletion' => ['DELETE', '/settings/profile'],
    'appearance page' => ['GET', '/settings/appearance'],
    'passkey registration options' => ['GET', '/user/passkeys/options'],
]);
