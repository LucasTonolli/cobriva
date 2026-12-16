<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the home page redirects to the charges list', function () {
    $this->get(route('home'))->assertRedirect(route('charges.index'));
});

test('guests are redirected to the login page', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'charges.index',
    'contacts.index',
    'templates.index',
    'inbox.index',
    'webhook-events.index',
    'whatsapp-requests.index',
    'integration.whatsapp',
    'settings.index',
]);

test('authenticated users can visit the MVP areas', function (string $routeName, string $component) {
    $this->actingAs(User::factory()->create())
        ->get(route($routeName))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component($component));
})->with([
    ['charges.index', 'charges/Index'],
    ['contacts.index', 'contacts/Index'],
    ['templates.index', 'templates/Index'],
    ['inbox.index', 'inbox/Index'],
    ['webhook-events.index', 'webhooks/Index'],
    ['whatsapp-requests.index', 'whatsapp-requests/Index'],
    ['integration.whatsapp', 'integration/WhatsApp'],
    ['settings.index', 'settings/Index'],
]);

test('pages receive the display timezone while dates stay in UTC', function () {
    expect(config('app.timezone'))->toBe('UTC');

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index'))
        ->assertInertia(fn (Assert $page) => $page->where('displayTimezone', 'America/Sao_Paulo'));
});
