<?php

use App\Enums\ChargeChannel;
use App\Enums\ChargeDispatchStatus;
use App\Enums\ChargeFinancialStatus;
use App\Models\Charge;
use App\Models\ChargeDispatch;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Models\Setting;
use App\Models\User;
use App\Support\PixPayload;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A payload that passes every validation rule, with optional overrides. Valid
 * after travelling to 2027-03-10 (any time of the day).
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validCharge(Contact $contact, array $overrides = []): array
{
    return [
        'contact_id' => $contact->id,
        'channel' => 'whatsapp',
        'amount_cents' => 123456,
        'description' => 'Aluguel de março',
        'due_date' => '2027-03-20',
        'send_date' => '2027-03-15',
        'send_slot' => '09:00',
        ...$overrides,
    ];
}

test('guests cannot see or change charges', function (string $method, string $routeName) {
    $charge = Charge::factory()->create();

    $this->{$method}(route($routeName, $charge))
        ->assertRedirect(route('login'));

    expect($charge->fresh()?->financial_status)->toBe(ChargeFinancialStatus::Pending);
})->with([
    'list' => ['get', 'charges.index'],
    'create form' => ['get', 'charges.create'],
    'create' => ['post', 'charges.store'],
    'show' => ['get', 'charges.show'],
    'edit form' => ['get', 'charges.edit'],
    'update' => ['put', 'charges.update'],
    'pay' => ['patch', 'charges.pay'],
    'cancel' => ['patch', 'charges.cancel'],
    'resend' => ['post', 'charges.resend'],
    'send now' => ['post', 'charges.send-now'],
]);

test('a charge is created pending, with the schedule in UTC and the Pix payload', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    $settings = Setting::factory()->create([
        'pix_key' => 'recebedor@example.com',
        'pix_receiver_name' => 'Fulano de Tal',
        'pix_receiver_city' => 'Sao Paulo',
    ]);
    $contact = Contact::factory()->create();

    $response = $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge($contact, ['description' => '  Aluguel de março ']))
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast.message', 'Cobrança criada.');

    $charge = Charge::sole();
    $response->assertRedirect(route('charges.show', $charge));

    expect($charge->contact_id)->toBe($contact->id)
        ->and($charge->amount_cents)->toBe(123456)
        ->and($charge->description)->toBe('Aluguel de março')
        ->and($charge->due_date->toDateString())->toBe('2027-03-20')
        ->and($charge->financial_status)->toBe(ChargeFinancialStatus::Pending)
        ->and($charge->scheduled_for->toIso8601String())->toBe('2027-03-15T12:00:00+00:00')
        ->and($charge->txid)->toMatch('/^[A-Z0-9]{25}$/')
        ->and($charge->pix_payload)->toBe(PixPayload::generate(
            $settings->pix_key,
            $settings->pix_receiver_name,
            $settings->pix_receiver_city,
            123456,
            $charge->txid,
        ));
});

test('contact, amount, description, dates and slot are required', function () {
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), [])
        ->assertSessionHasErrors([
            'contact_id' => 'O campo contato é obrigatório.',
            'amount_cents' => 'O campo valor é obrigatório.',
            'description' => 'O campo descrição é obrigatório.',
            'due_date' => 'O campo vencimento é obrigatório.',
            'send_date' => 'O campo data de envio é obrigatório.',
            'send_slot' => 'O campo horário de envio é obrigatório.',
        ]);

    expect(Charge::count())->toBe(0);
});

test('the contact must exist and be active', function (bool $isDeleted) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $contact = Contact::factory()->create();

    if ($isDeleted) {
        $contact->delete();
    }

    $payload = validCharge($contact, $isDeleted ? [] : ['contact_id' => $contact->id + 1]);

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), $payload)
        ->assertSessionHasErrors(['contact_id' => 'Escolha um contato ativo.']);

    expect(Charge::count())->toBe(0);
})->with([
    'deleted contact' => true,
    'missing contact' => false,
]);

test('the amount must be greater than zero', function (int $amountCents) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), ['amount_cents' => $amountCents]))
        ->assertSessionHasErrors(['amount_cents' => 'O valor precisa ser maior que zero.']);

    expect(Charge::count())->toBe(0);
})->with([
    'zero' => 0,
    'negative' => -100,
]);

test('the database refuses an amount that is not positive', function () {
    $charge = Charge::factory()->create();

    expect(fn () => Charge::query()->whereKey($charge->id)->update(['amount_cents' => 0]))
        ->toThrow(QueryException::class);
});

test('the channel must be WhatsApp or e-mail', function (?string $channel) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), ['channel' => $channel]))
        ->assertSessionHasErrors('channel');

    expect(Charge::query()->exists())->toBeFalse();
})->with([
    'missing' => [null],
    'unknown' => ['sms'],
]);

test('the e-mail channel needs a contact with an e-mail', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->withoutEmail()->create(), ['channel' => 'email']))
        ->assertSessionHasErrors(['channel' => 'O contato não tem e-mail. Escolha WhatsApp ou cadastre um e-mail no contato.']);

    expect(Charge::query()->exists())->toBeFalse();
});

test('a charge is saved with the e-mail channel and can be switched back to WhatsApp', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $contact = Contact::factory()->create(['email' => 'maria@example.com']);
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('charges.store'), validCharge($contact, ['channel' => 'email']))
        ->assertSessionHasNoErrors();

    $charge = Charge::query()->sole();
    expect($charge->channel)->toBe(ChargeChannel::Email);

    $this->actingAs($user)
        ->put(route('charges.update', $charge), validCharge($contact, ['channel' => 'whatsapp']))
        ->assertSessionHasNoErrors();

    expect($charge->fresh()?->channel)->toBe(ChargeChannel::WhatsApp);
});

test('the send slot must be one of the configured slots', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create(['send_slots' => ['09:00', '15:00']]);

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), ['send_slot' => '12:00']))
        ->assertSessionHasErrors(['send_slot' => 'Escolha um dos horários de envio configurados.']);

    expect(Charge::count())->toBe(0);
});

test('the send moment must be in the future in São Paulo time', function (string $sendDate, string $sendSlot) {
    // 15:00 in São Paulo.
    $this->travelTo(Carbon::parse('2027-03-10 18:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'send_date' => $sendDate,
            'send_slot' => $sendSlot,
        ]))
        ->assertSessionHasErrors(['send_date' => 'A data e o horário de envio precisam estar no futuro.']);

    expect(Charge::count())->toBe(0);
})->with([
    'past date' => ['2027-03-09', '18:00'],
    'today at a past slot' => ['2027-03-10', '12:00'],
    'today at the current slot' => ['2027-03-10', '15:00'],
]);

test('a later slot today is accepted', function () {
    // 15:00 in São Paulo.
    $this->travelTo(Carbon::parse('2027-03-10 18:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'send_date' => '2027-03-10',
            'send_slot' => '18:00',
        ]))
        ->assertSessionHasNoErrors();

    expect(Charge::sole()->scheduled_for->toIso8601String())->toBe('2027-03-10T21:00:00+00:00');
});

test('a charge cannot be saved before the Pix receiver is configured', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create()))
        ->assertSessionHasErrors(['pix' => 'Configure o recebedor Pix nas configurações antes de salvar cobranças.']);

    expect(Charge::count())->toBe(0);
});

test('the form lists the active contacts, the channels, the send slots, the Pix key types and what is configured', function () {
    Setting::factory()->create(['send_slots' => ['09:00', '15:00'], 'pix_key' => null, 'pix_key_type' => null]);
    Contact::factory()->withoutEmail()->create(['name' => 'Bruno']);
    Contact::factory()->create(['name' => 'Ana']);
    Contact::factory()->trashed()->create(['name' => 'Carla']);

    $this->actingAs(User::factory()->create())
        ->get(route('charges.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('charges/Form')
            ->where('charge', null)
            ->where('contacts.0.name', 'Ana')
            ->where('contacts.0.has_email', true)
            ->where('contacts.1.name', 'Bruno')
            ->where('contacts.1.has_email', false)
            ->has('contacts', 2)
            ->where('channels', [['value' => 'whatsapp', 'label' => 'WhatsApp'], ['value' => 'email', 'label' => 'E-mail']])
            ->where('sendSlots', ['09:00', '15:00'])
            ->where('isReceiverConfigured', true)
            ->where('hasDefaultPixKey', false)
            ->where('pixKeyTypes.0', ['value' => 'cpf', 'label' => 'CPF'])
            ->has('pixKeyTypes', 5),
        );
});

test('a charge with a specific key stores it normalized and uses it with the receiver of the settings', function (string $type, string $typed, string $normalized) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create([
        'pix_key' => 'padrao@example.com',
        'pix_receiver_name' => 'Fulano de Tal',
        'pix_receiver_city' => 'Sao Paulo',
    ]);

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'use_specific_pix_key' => true,
            'pix_key_type' => $type,
            'pix_key' => $typed,
        ]))
        ->assertSessionHasNoErrors();

    $charge = Charge::sole();

    expect($charge->pix_key_type?->value)->toBe($type)
        ->and($charge->pix_key)->toBe($normalized)
        ->and($charge->pix_payload)->toBe(PixPayload::generate(
            $normalized,
            'Fulano de Tal',
            'Sao Paulo',
            123456,
            $charge->txid,
        ));
})->with([
    'CPF with punctuation' => ['cpf', '529.982.247-25', '52998224725'],
    'mobile phone with area code' => ['phone', '(11) 91234-5678', '+5511912345678'],
]);

test('a specific key that is not valid for its type is refused', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'use_specific_pix_key' => true,
            'pix_key_type' => 'cpf',
            'pix_key' => '111.111.111-11',
        ]))
        ->assertSessionHasErrors(['pix_key' => 'Informe um CPF válido.']);

    expect(Charge::count())->toBe(0);
});

test('the type and the specific key are required when a specific key is used', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), ['use_specific_pix_key' => true]))
        ->assertSessionHasErrors([
            'pix_key_type' => 'O campo tipo de chave Pix é obrigatório.',
            'pix_key' => 'O campo chave Pix é obrigatório.',
        ]);

    expect(Charge::count())->toBe(0);
});

test('key fields sent without choosing a specific key are ignored', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    $settings = Setting::factory()->create();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'use_specific_pix_key' => false,
            'pix_key_type' => 'email',
            'pix_key' => 'outra@example.com',
        ]))
        ->assertSessionHasNoErrors();

    $charge = Charge::sole();

    expect($charge->pix_key_type)->toBeNull()
        ->and($charge->pix_key)->toBeNull()
        ->and($charge->pix_payload)->toContain($settings->pix_key)
        ->and($charge->pix_payload)->not->toContain('outra@example.com');
});

test('a charge with a specific key is saved without a default key in the settings', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create(['pix_key_type' => null, 'pix_key' => null]);

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'use_specific_pix_key' => true,
            'pix_key_type' => 'email',
            'pix_key' => 'outra@example.com',
        ]))
        ->assertSessionHasNoErrors();

    expect(Charge::sole()->pix_key)->toBe('outra@example.com');
});

test('a charge with a specific key still needs the receiver name and city', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create(['pix_receiver_city' => null]);

    $this->actingAs(User::factory()->create())
        ->post(route('charges.store'), validCharge(Contact::factory()->create(), [
            'use_specific_pix_key' => true,
            'pix_key_type' => 'email',
            'pix_key' => 'outra@example.com',
        ]))
        ->assertSessionHasErrors(['pix' => 'Configure o recebedor Pix nas configurações antes de salvar cobranças.']);

    expect(Charge::count())->toBe(0);
});

test('editing a charge back to the default key clears the specific key and regenerates the Pix', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    $settings = Setting::factory()->create();
    $charge = Charge::factory()->withSpecificPixKey()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('charges.update', $charge), validCharge($charge->contact, ['use_specific_pix_key' => false]))
        ->assertSessionHasNoErrors();

    $charge->refresh();

    expect($charge->pix_key_type)->toBeNull()
        ->and($charge->pix_key)->toBeNull()
        ->and($charge->pix_payload)->toContain($settings->pix_key)
        ->and($charge->pix_payload)->not->toContain('outra@example.com');
});

test('editing a charge to a specific key regenerates the Pix with it', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    $settings = Setting::factory()->create();
    $charge = Charge::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('charges.update', $charge), validCharge($charge->contact, [
            'use_specific_pix_key' => true,
            'pix_key_type' => 'email',
            'pix_key' => 'Outra@Example.com',
        ]))
        ->assertSessionHasNoErrors();

    $charge->refresh();

    expect($charge->pix_key)->toBe('outra@example.com')
        ->and($charge->pix_payload)->toContain('outra@example.com')
        ->and($charge->pix_payload)->not->toContain($settings->pix_key);
});

test('changing the settings does not change the Pix code of an existing charge', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('charges.store'), validCharge(Contact::factory()->create()))
        ->assertSessionHasNoErrors();

    $payload = Charge::sole()->pix_payload;

    $this->put(route('settings.update'), [
        'pix_key_type' => 'email',
        'pix_key' => 'nova@example.com',
        'pix_receiver_name' => 'Outro Nome',
        'pix_receiver_city' => 'Curitiba',
        'send_slots' => ['09:00'],
    ])->assertSessionHasNoErrors();

    expect(Charge::sole()->pix_payload)->toBe($payload);
});

test('the database refuses a key type without a key', function () {
    $charge = Charge::factory()->create();

    expect(fn () => Charge::query()->whereKey($charge->id)->update(['pix_key_type' => 'email']))
        ->toThrow(QueryException::class);
});

test('the charge page shows the specific key, or none for the default key', function (string $state, ?array $pixKey) {
    $charge = Charge::factory()->{$state}()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page
            ->where('charge.pix_key', $pixKey),
        );
})->with([
    'specific key' => ['withSpecificPixKey', ['type' => 'email', 'type_label' => 'E-mail', 'key' => 'outra@example.com']],
    'default key' => ['pending', null],
]);

test('a pending or overdue charge is updated, keeping its txid and regenerating the Pix', function (string $state) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    $settings = Setting::factory()->create();
    $charge = Charge::factory()->{$state}()->create();
    $txid = $charge->txid;
    $contact = Contact::factory()->create();

    $this->actingAs(User::factory()->create())
        ->put(route('charges.update', $charge), validCharge($contact, [
            'amount_cents' => 5000,
            'send_date' => '2027-03-12',
            'send_slot' => '15:00',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Cobrança atualizada.');

    $charge->refresh();

    expect($charge->contact_id)->toBe($contact->id)
        ->and($charge->amount_cents)->toBe(5000)
        ->and($charge->scheduled_for->toIso8601String())->toBe('2027-03-12T18:00:00+00:00')
        ->and($charge->txid)->toBe($txid)
        ->and($charge->pix_payload)->toBe(PixPayload::generate(
            $settings->pix_key,
            $settings->pix_receiver_name,
            $settings->pix_receiver_city,
            5000,
            $txid,
        ));
})->with([
    'pending' => 'pending',
    'overdue' => 'overdue',
]);

test('a paid or canceled charge cannot be edited', function (string $state) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $charge = Charge::factory()->{$state}()->create(['amount_cents' => 1000]);

    $this->actingAs(User::factory()->create())
        ->get(route('charges.edit', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Esta cobrança não pode mais ser editada.');

    $this->put(route('charges.update', $charge), validCharge($charge->contact, ['amount_cents' => 5000]))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.type', 'error');

    expect($charge->fresh()?->amount_cents)->toBe(1000);
})->with([
    'paid' => 'paid',
    'canceled' => 'canceled',
]);

test('a pending or overdue charge is marked as paid', function (string $state) {
    $this->freezeSecond();
    $charge = Charge::factory()->{$state}()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('charges.show', $charge))
        ->patch(route('charges.pay', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Cobrança marcada como paga.');

    $charge->refresh();

    expect($charge->financial_status)->toBe(ChargeFinancialStatus::Paid)
        ->and($charge->paid_at?->equalTo(now()))->toBeTrue();
})->with([
    'pending' => 'pending',
    'overdue' => 'overdue',
]);

test('a pending or overdue charge is canceled', function (string $state) {
    $this->freezeSecond();
    $charge = Charge::factory()->{$state}()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('charges.show', $charge))
        ->patch(route('charges.cancel', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Cobrança cancelada.');

    $charge->refresh();

    expect($charge->financial_status)->toBe(ChargeFinancialStatus::Canceled)
        ->and($charge->canceled_at?->equalTo(now()))->toBeTrue();
})->with([
    'pending' => 'pending',
    'overdue' => 'overdue',
]);

test('paid and canceled are final', function (string $state, string $action, string $message) {
    $charge = Charge::factory()->{$state}()->create();
    $expected = $charge->financial_status;

    $this->actingAs(User::factory()->create())
        ->patch(route($action, $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.type', 'error')
        ->assertInertiaFlash('toast.message', $message);

    expect($charge->fresh()?->financial_status)->toBe($expected);
})->with([
    'cancel a paid charge' => ['paid', 'charges.cancel', 'Só cobranças pendentes podem ser canceladas.'],
    'pay a canceled charge' => ['canceled', 'charges.pay', 'Só cobranças pendentes podem ser marcadas como pagas.'],
    'pay a paid charge' => ['paid', 'charges.pay', 'Só cobranças pendentes podem ser marcadas como pagas.'],
    'cancel a canceled charge' => ['canceled', 'charges.cancel', 'Só cobranças pendentes podem ser canceladas.'],
]);

test('a charge is overdue from the day after its due date in São Paulo', function (string $now, string $status) {
    $charge = Charge::factory()->create(['due_date' => '2027-03-10']);
    $this->travelTo(Carbon::parse($now, 'UTC'));

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page
            ->component('charges/Show')
            ->where('charge.status.value', $status),
        );
})->with([
    // 23:59 on the due date in São Paulo, already the next day in UTC.
    'last minute of the due date' => ['2027-03-11 02:59', 'pendente'],
    'first minute of the next day' => ['2027-03-11 03:00', 'vencida'],
]);

test('the send status is scheduled only while the charge is pending', function (string $state, ?array $sendStatus) {
    $charge = Charge::factory()->{$state}()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page
            ->where('charge.send_status', $sendStatus),
        );
})->with([
    'pending' => ['pending', ['value' => 'agendada', 'label' => 'Agendada']],
    'overdue' => ['overdue', ['value' => 'agendada', 'label' => 'Agendada']],
    'paid' => ['paid', null],
    'canceled' => ['canceled', null],
]);

test('the send status comes from the latest attempt', function (string $state, array $sendStatus, ?string $sendError) {
    $charge = Charge::factory()->create();
    ChargeDispatch::factory()->for($charge)->failed()->create(['error_message' => 'First failure.']);
    ChargeDispatch::factory()->for($charge)->{$state}()->create(['error_message' => $state === 'failed' ? 'Second failure.' : null]);

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page
            ->where('charge.send_status', $sendStatus)
            ->where('charge.send_error', $sendError),
        );
})->with([
    'sent' => ['sent', ['value' => 'enviada', 'label' => 'Enviada'], null],
    'failed' => ['failed', ['value' => 'falhou', 'label' => 'Falhou'], 'Second failure.'],
]);

test('a paid charge keeps the status of its last attempt', function () {
    $charge = Charge::factory()->paid()->create();
    ChargeDispatch::factory()->for($charge)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page
            ->where('charge.send_status.value', 'enviada'),
        );
});

test('a charge cannot be edited after a send attempt', function (string $state) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $charge = Charge::factory()->create(['description' => 'Original']);
    ChargeDispatch::factory()->for($charge)->{$state}()->create();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('charges.edit', $charge))
        ->assertRedirect(route('charges.show', $charge));

    $this->actingAs($user)
        ->put(route('charges.update', $charge), validCharge($charge->contact, ['description' => 'Changed']))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Esta cobrança não pode mais ser editada.');

    expect($charge->fresh()?->description)->toBe('Original');
})->with(['sent', 'failed']);

test('a pending charge whose send failed is sent again as a new attempt', function () {
    MessageTemplate::factory()->active()->create();
    $charge = Charge::factory()->create();
    ChargeDispatch::factory()->for($charge)->failed()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('charges.show', $charge))
        ->post(route('charges.resend', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Reenvio solicitado.');

    expect($charge->dispatches()->count())->toBe(2)
        ->and($charge->latestDispatch()->first()?->status)->toBe(ChargeDispatchStatus::Sent);
});

test('the resend is refused unless the charge is pending and its last send failed', function (string $chargeState, ?string $dispatchState) {
    MessageTemplate::factory()->active()->create();
    $charge = Charge::factory()->{$chargeState}()->create();

    if ($dispatchState !== null) {
        ChargeDispatch::factory()->for($charge)->{$dispatchState}()->create();
    }

    $attempts = $charge->dispatches()->count();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.resend', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Só cobranças pendentes com envio falho podem ser reenviadas.');

    expect($charge->dispatches()->count())->toBe($attempts);
})->with([
    'scheduled' => ['pending', null],
    'sent' => ['pending', 'sent'],
    'paid after a failure' => ['paid', 'failed'],
    'canceled after a failure' => ['canceled', 'failed'],
]);

test('a scheduled charge is sent now, with the send moved to this moment, and only once', function () {
    $this->travelTo(Carbon::parse('2027-03-10 17:37', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = Charge::factory()->create(['send_date' => '2027-03-15', 'send_slot' => '09:00']);
    $charge->schedule();
    $charge->save();
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('charges.show', $charge))
        ->assertInertia(fn (Assert $page) => $page->where('charge.can_send_now', true));

    $this->actingAs($user)
        ->from(route('charges.index'))
        ->post(route('charges.send-now', $charge))
        ->assertRedirect(route('charges.index'))
        ->assertInertiaFlash('toast.message', 'Envio solicitado.');

    $charge->refresh();
    expect($charge->send_date->toDateString())->toBe('2027-03-10')
        ->and($charge->send_slot)->toBe('14:37')
        ->and($charge->scheduled_for->equalTo(Carbon::parse('2027-03-10 17:37', 'UTC')))->toBeTrue()
        ->and($charge->dispatches()->sole()->status)->toBe(ChargeDispatchStatus::Sent);

    $this->artisan('charges:send-due')->assertSuccessful();

    expect($charge->dispatches()->count())->toBe(1);
});

test('sending now is refused unless the charge is pending and was not sent yet', function (string $chargeState, ?string $dispatchState) {
    MessageTemplate::factory()->active()->create();
    $charge = Charge::factory()->{$chargeState}()->create(['send_date' => '2027-03-15', 'send_slot' => '09:00']);

    if ($dispatchState !== null) {
        ChargeDispatch::factory()->for($charge)->{$dispatchState}()->create();
    }

    $attempts = $charge->dispatches()->count();

    $this->actingAs(User::factory()->create())
        ->post(route('charges.send-now', $charge))
        ->assertRedirect(route('charges.show', $charge))
        ->assertInertiaFlash('toast.message', 'Só cobranças agendadas e ainda não enviadas podem ser enviadas agora.');

    $charge->refresh();
    expect($charge->dispatches()->count())->toBe($attempts)
        ->and($charge->send_date->toDateString())->toBe('2027-03-15')
        ->and($charge->send_slot)->toBe('09:00');
})->with([
    'sent' => ['pending', 'sent'],
    'failed' => ['pending', 'failed'],
    'paid' => ['paid', null],
    'canceled' => ['canceled', null],
]);

test('the charge page shows the Pix code without the contact phone or e-mail', function () {
    $contact = Contact::factory()->create(['phone' => '+5511912345678', 'email' => 'maria@example.com']);
    $charge = Charge::factory()->for($contact)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.show', $charge))
        ->assertOk()
        ->assertDontSee('maria@example.com')
        ->assertDontSee('+5511912345678')
        ->assertInertia(fn (Assert $page) => $page
            ->where('charge.pix_payload', $charge->pix_payload)
            ->where('charge.public_url', route('public-charges.show', $charge->public_token))
            ->where('charge.contact.name', $contact->name),
        );
});

test('the charges of a deleted contact are listed with the contact marked as deleted', function () {
    $charge = Charge::factory()->create();
    $charge->contact->delete();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('charges', 1)
            ->where('charges.0.contact.is_deleted', true)
            ->where('charges.0.public_url', route('public-charges.show', $charge->public_token)),
        );
});

test('the list is filtered by financial status', function (string $status, string $description) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Charge::factory()->create(['description' => 'pendente']);
    Charge::factory()->overdue()->create(['description' => 'vencida']);
    Charge::factory()->paid()->create(['description' => 'paga']);
    Charge::factory()->canceled()->create(['description' => 'cancelada']);

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index', ['status' => $status]))
        ->assertInertia(fn (Assert $page) => $page
            ->component('charges/Index')
            ->where('filters.status', $status)
            ->has('charges', 1)
            ->where('charges.0.description', $description),
        );
})->with([
    'pending' => ['pendente', 'pendente'],
    'overdue' => ['vencida', 'vencida'],
    'paid' => ['paga', 'paga'],
    'canceled' => ['cancelada', 'cancelada'],
]);

test('the list is filtered by the send status of the latest attempt', function (string $sendStatus, string $description) {
    Charge::factory()->create(['description' => 'agendada']);
    $sent = Charge::factory()->create(['description' => 'enviada']);
    ChargeDispatch::factory()->for($sent)->failed()->create();
    ChargeDispatch::factory()->for($sent)->create();
    $failed = Charge::factory()->create(['description' => 'falhou']);
    ChargeDispatch::factory()->for($failed)->failed()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index', ['send_status' => $sendStatus]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('charges', 1)
            ->where('charges.0.description', $description),
        );
})->with([
    'scheduled' => ['agendada', 'agendada'],
    'sent' => ['enviada', 'enviada'],
    'failed' => ['falhou', 'falhou'],
]);

test('the list is filtered by send status', function () {
    $pending = Charge::factory()->create();
    $overdue = Charge::factory()->overdue()->create();
    Charge::factory()->paid()->create();
    Charge::factory()->canceled()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index', ['send_status' => 'agendada']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.send_status', 'agendada')
            ->has('charges', 2)
            ->where('charges', fn ($charges) => collect($charges)->pluck('id')->sort()->values()->all() === [$pending->id, $overdue->id]),
        );
});

test('the list shows every charge, latest send first, when no filter is given', function () {
    $earlier = Charge::factory()->create(['send_date' => now()->addDays(2)->toDateString()]);
    $later = Charge::factory()->create(['send_date' => now()->addDays(5)->toDateString()]);
    Charge::factory()->paid()->create(['send_date' => now()->addDay()->toDateString()]);

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index', ['status' => 'unknown']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', null)
            ->has('charges', 3)
            ->where('charges.0.id', $later->id)
            ->where('charges.1.id', $earlier->id),
        );
});
