<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot see the integration guide', function () {
    $this->get(route('integration.whatsapp'))->assertRedirect(route('login'));
});

test('the guide reports which credentials are configured, without their values', function () {
    config([
        'services.whatsapp.driver' => 'cloud',
        'services.whatsapp.access_token' => 'secret-access-token',
        'services.whatsapp.phone_number_id' => '1234567890',
        'services.whatsapp.business_account_id' => null,
        'services.whatsapp.app_secret' => 'secret-app-secret',
        'services.whatsapp.verify_token' => '',
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('integration.whatsapp'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('integration/WhatsApp')
            ->where('driver', 'cloud')
            ->where('webhookUrl', route('webhooks.whatsapp.verify'))
            ->where('checks', [
                ['variable' => 'WHATSAPP_ACCESS_TOKEN', 'configured' => true],
                ['variable' => 'WHATSAPP_PHONE_NUMBER_ID', 'configured' => true],
                ['variable' => 'WHATSAPP_BUSINESS_ACCOUNT_ID', 'configured' => false],
                ['variable' => 'WHATSAPP_APP_SECRET', 'configured' => true],
                ['variable' => 'WHATSAPP_VERIFY_TOKEN', 'configured' => false],
            ])
            ->where('canTestConnection', false))
        ->assertDontSee('secret-access-token')
        ->assertDontSee('secret-app-secret')
        ->assertDontSee('1234567890');
});

test('the connection can be tested only in cloud mode with the sending credentials', function (string $driver, ?string $businessAccountId, bool $expected) {
    config([
        'services.whatsapp.driver' => $driver,
        'services.whatsapp.access_token' => 'secret-access-token',
        'services.whatsapp.phone_number_id' => '1234567890',
        'services.whatsapp.business_account_id' => $businessAccountId,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('integration.whatsapp'))
        ->assertInertia(fn (Assert $page) => $page->where('canTestConnection', $expected));
})->with([
    'cloud with credentials' => ['cloud', '2222', true],
    'cloud missing the WABA id' => ['cloud', null, false],
    'test mode' => ['fake', '2222', false],
]);
