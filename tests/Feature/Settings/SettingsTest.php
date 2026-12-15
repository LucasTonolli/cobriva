<?php

use App\Enums\PixKeyType;
use App\Models\Setting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A payload that passes every validation rule, with optional overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validSettings(array $overrides = []): array
{
    return [
        'pix_key_type' => 'email',
        'pix_key' => 'cobrancas@example.com',
        'pix_receiver_name' => 'Fulano de Tal',
        'pix_receiver_city' => 'Sao Paulo',
        'send_slots' => ['09:00', '12:00', '15:00', '18:00'],
        ...$overrides,
    ];
}

test('settings page shows the initial values and creates a single record', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('settings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Index')
            ->where('settings.pix_key_type', null)
            ->where('settings.pix_key', null)
            ->where('settings.pix_receiver_name', null)
            ->where('settings.pix_receiver_city', null)
            ->where('settings.send_slots', ['09:00', '12:00', '15:00', '18:00']),
        );

    $this->actingAs($user)->get(route('settings.index'))->assertOk();

    expect(Setting::count())->toBe(1);
});

test('settings page shows the saved values', function () {
    $setting = Setting::factory()->create(['send_slots' => ['10:30']]);

    $this->actingAs(User::factory()->create())
        ->get(route('settings.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('settings.pix_key_type', 'email')
            ->where('settings.pix_key', $setting->pix_key)
            ->where('settings.send_slots', ['10:30'])
            ->has('pixKeyTypes', count(PixKeyType::cases()))
            ->where('pixKeyTypes.0', ['value' => 'cpf', 'label' => 'CPF']),
        );
});

test('settings are saved with the send slots in order', function () {
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('settings.index'))
        ->put(route('settings.update'), validSettings([
            'pix_key_type' => 'phone',
            'pix_key' => '+5511912345678',
            'send_slots' => ['17:45', '09:30', '13:00'],
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('settings.index'));

    $setting = Setting::sole();

    expect($setting->pix_key_type)->toBe(PixKeyType::Phone)
        ->and($setting->pix_key)->toBe('+5511912345678')
        ->and($setting->pix_receiver_name)->toBe('Fulano de Tal')
        ->and($setting->pix_receiver_city)->toBe('Sao Paulo')
        ->and($setting->send_slots)->toBe(['09:30', '13:00', '17:45']);
});

test('saving settings creates the record when it does not exist yet', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings())
        ->assertSessionHasNoErrors();

    expect(Setting::sole()->pix_receiver_name)->toBe('Fulano de Tal');
});

test('guests cannot update the settings', function () {
    $this->put(route('settings.update'), validSettings())
        ->assertRedirect(route('login'));

    expect(Setting::count())->toBe(0);
});

test('pix receiver data is required', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings([
            'pix_key_type' => '',
            'pix_key' => '',
            'pix_receiver_name' => '',
            'pix_receiver_city' => '',
        ]))
        ->assertSessionHasErrors([
            'pix_key_type' => 'O campo tipo de chave Pix é obrigatório.',
            'pix_key' => 'O campo chave Pix é obrigatório.',
            'pix_receiver_name' => 'O campo nome do recebedor é obrigatório.',
            'pix_receiver_city' => 'O campo cidade do recebedor é obrigatório.',
        ]);
});

test('pix receiver fields respect the BR Code length limits', function (string $field, int $limit, string $message) {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings([$field => str_repeat('a', $limit + 1)]))
        ->assertSessionHasErrors([$field => $message]);
})->with([
    'pix key over 77' => ['pix_key', 77, 'O campo chave Pix não pode ser superior a 77 caracteres.'],
    'receiver name over 25' => ['pix_receiver_name', 25, 'O campo nome do recebedor não pode ser superior a 25 caracteres.'],
    'receiver city over 15' => ['pix_receiver_city', 15, 'O campo cidade do recebedor não pode ser superior a 15 caracteres.'],
]);

test('pix receiver fields accept accented values at the length limit', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings([
            'pix_key' => str_repeat('a', 64).'@examples.com',
            'pix_receiver_name' => str_repeat('ã', 25),
            'pix_receiver_city' => str_repeat('é', 15),
        ]))
        ->assertSessionHasNoErrors();

    $setting = Setting::sole();

    expect($setting->pix_receiver_name)->toBe(str_repeat('ã', 25))
        ->and($setting->pix_receiver_city)->toBe(str_repeat('é', 15));
});

test('the pix key type must be a known type', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['pix_key_type' => 'iban']))
        ->assertSessionHasErrors(['pix_key_type' => 'O tipo de chave Pix selecionado é inválido.']);
});

test('the pix key must be valid for the chosen type', function (string $type, string $key, string $message) {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['pix_key_type' => $type, 'pix_key' => $key]))
        ->assertSessionHasErrors(['pix_key' => $message]);

    expect(Setting::count())->toBe(0);
})->with([
    'CPF with wrong check digit' => ['cpf', '529.982.247-24', 'Informe um CPF válido.'],
    'CNPJ with wrong check digit' => ['cnpj', '11.222.333/0001-82', 'Informe um CNPJ válido.'],
    'e-mail without domain' => ['email', 'fulano@', 'Informe um e-mail válido.'],
    'phone without area code' => ['phone', '91234-5678', 'Informe um celular brasileiro com DDD.'],
    'random key too short' => ['random', '123e4567-e89b', 'Informe uma chave aleatória válida.'],
    'e-mail given as CPF' => ['cpf', 'fulano@example.com', 'Informe um CPF válido.'],
]);

test('the pix key is saved in the canonical format of its type', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['pix_key_type' => 'cpf', 'pix_key' => '529.982.247-25']))
        ->assertSessionHasNoErrors();

    expect(Setting::sole()->pix_key)->toBe('52998224725');
});

test('at least one send slot is required', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['send_slots' => []]))
        ->assertSessionHasErrors(['send_slots' => 'Adicione pelo menos um horário de envio.']);
});

test('send slots must use the HH:MM format', function (string $slot) {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['send_slots' => ['12:00', $slot]]))
        ->assertSessionHasErrors(['send_slots.1' => 'Informe o horário no formato HH:MM.']);
})->with([
    'hour suffix' => '9h',
    'single digit hour' => '9:00',
    'invalid hour' => '25:00',
    'seconds included' => '10:00:00',
]);

test('send slots must be within business hours', function (string $slot) {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['send_slots' => ['12:00', $slot]]))
        ->assertSessionHasErrors(['send_slots.1' => 'Os horários devem estar entre 09:00 e 18:00.']);
})->with([
    'before 09:00' => '08:59',
    'after 18:00' => '18:01',
]);

test('send slots accept the business hours boundaries', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['send_slots' => ['18:00', '09:00']]))
        ->assertSessionHasNoErrors();

    expect(Setting::sole()->send_slots)->toBe(['09:00', '18:00']);
});

test('send slots cannot be repeated', function () {
    $this->actingAs(User::factory()->create())
        ->put(route('settings.update'), validSettings(['send_slots' => ['12:00', '15:00', '12:00']]))
        ->assertSessionHasErrors(['send_slots.2' => 'Este horário está repetido.']);
});
