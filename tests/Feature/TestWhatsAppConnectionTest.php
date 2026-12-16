<?php

use App\Models\User;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'services.whatsapp.driver' => 'cloud',
        'services.whatsapp.graph_version' => 'v27.0',
        'services.whatsapp.access_token' => 'test-token',
        'services.whatsapp.phone_number_id' => '1111',
        'services.whatsapp.business_account_id' => '2222',
    ]);
});

test('guests cannot test the connection', function () {
    Http::fake();

    $this->post(route('integration.whatsapp.test'))->assertRedirect(route('login'));

    Http::assertNothingSent();
});

test('a working connection shows the number and the account', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111*' => Http::response([
            'display_phone_number' => '+55 11 91234-5678',
            'verified_name' => 'Cobriva',
            'quality_rating' => 'GREEN',
        ]),
        'graph.facebook.com/v27.0/2222*' => Http::response(['id' => '2222', 'name' => 'Cobriva WABA']),
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('integration.whatsapp.test'))
        ->assertRedirect(route('integration.whatsapp'))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Conexão com a Cloud API funcionando.'])
        ->assertInertiaFlash('connectionCheck', [
            'display_phone_number' => '+55 11 91234-5678',
            'verified_name' => 'Cobriva',
            'quality_rating' => 'GREEN',
            'business_account_name' => 'Cobriva WABA',
        ]);
});

test('a Meta error is reported in the toast', function () {
    Http::fake([
        'graph.facebook.com/*' => Http::response([
            'error' => ['message' => 'Invalid OAuth access token.', 'type' => 'OAuthException', 'code' => 190],
        ], 401),
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('integration.whatsapp.test'))
        ->assertRedirect(route('integration.whatsapp'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'O teste de conexão falhou: Invalid OAuth access token.'])
        ->assertInertiaFlashMissing('connectionCheck');
});

test('missing credentials are reported without calling Meta', function () {
    Http::fake();
    config(['services.whatsapp.business_account_id' => null]);
    app()->forgetInstance(WhatsAppGateway::class);

    $this->actingAs(User::factory()->create())
        ->post(route('integration.whatsapp.test'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Preencha as credenciais que faltam antes de testar a conexão.']);

    Http::assertNothingSent();
});

test('test mode has no connection to test', function () {
    Http::fake();
    config(['services.whatsapp.driver' => 'fake']);

    $this->actingAs(User::factory()->create())
        ->post(route('integration.whatsapp.test'))
        ->assertInertiaFlash('toast', ['type' => 'warn', 'message' => 'O modo de teste está ativo: não há conexão para testar.']);

    Http::assertNothingSent();
});
