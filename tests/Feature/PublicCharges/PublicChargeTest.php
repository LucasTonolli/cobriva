<?php

use App\Models\Charge;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\User;
use App\Support\PixQrCode;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;

test('a new charge gets a long random public token', function () {
    $first = Charge::factory()->create();
    $second = Charge::factory()->create();

    expect($first->public_token)->toMatch('/^[A-Za-z0-9]{48}$/')
        ->and($second->public_token)->not->toBe($first->public_token);
});

test('the public token does not change when the charge is edited', function () {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create();
    $charge = Charge::factory()->create();
    $token = $charge->public_token;

    $this->actingAs(User::factory()->create())
        ->put(route('charges.update', $charge), [
            'contact_id' => $charge->contact_id,
            'channel' => 'whatsapp',
            'amount_cents' => 5000,
            'description' => 'Outra descrição',
            'due_date' => '2027-03-20',
            'send_date' => '2027-03-15',
            'send_slot' => '09:00',
            'public_token' => 'tentativa-de-troca',
        ])
        ->assertSessionHasNoErrors();

    expect($charge->fresh()?->public_token)->toBe($token);
});

test('a pending or overdue charge shows the payment data without login', function (string $state, string $status) {
    $this->travelTo(Carbon::parse('2027-03-10 12:00', 'UTC'));
    Setting::factory()->create(['pix_receiver_name' => 'Fulano de Tal']);
    $charge = Charge::factory()->{$state}()->create([
        'amount_cents' => 123456,
        'description' => 'Aluguel de março',
        'due_date' => $state === 'overdue' ? '2027-03-09' : '2027-03-20',
    ]);

    $this->get(route('public-charges.show', $charge->public_token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Charge')
            ->where('charge.receiver_name', 'Fulano de Tal')
            ->where('charge.description', 'Aluguel de março')
            ->where('charge.amount_cents', 123456)
            ->where('charge.due_date', $charge->due_date->toDateString())
            ->where('charge.status.value', $status)
            ->where('payment.pix_payload', $charge->pix_payload)
            ->where('payment.qr_code_svg', PixQrCode::svg($charge->pix_payload)),
        );
})->with([
    'pending' => ['pending', 'pendente'],
    'overdue' => ['overdue', 'vencida'],
]);

test('a paid or canceled charge shows only its status, without payment data', function (string $state, string $status) {
    $charge = Charge::factory()->{$state}()->create();

    $this->get(route('public-charges.show', $charge->public_token))
        ->assertOk()
        ->assertDontSee($charge->pix_payload)
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/Charge')
            ->where('charge.status.value', $status)
            ->where('payment', null),
        );
})->with([
    'paid' => ['paid', 'paga'],
    'canceled' => ['canceled', 'cancelada'],
]);

test('an unknown token gets a neutral page', function (string $token) {
    Charge::factory()->create();

    $this->get(route('public-charges.show', $token))
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('public/ChargeNotFound')
            ->missing('charge')
            ->missing('payment'),
        );
})->with([
    'random token' => str_repeat('a', 48),
    'short token' => 'abc',
]);

test('the public page never exposes the contact data', function () {
    $contact = Contact::factory()->create([
        'name' => 'Maria Souza',
        'phone' => '+5511912345678',
        'email' => 'maria@example.com',
    ]);
    $charge = Charge::factory()->for($contact)->create();

    $this->get(route('public-charges.show', $charge->public_token))
        ->assertOk()
        ->assertDontSee('+5511912345678')
        ->assertDontSee('11912345678')
        ->assertDontSee('maria@example.com')
        ->assertDontSee('Maria Souza');
});

test('the public page is not indexed and does not leak the referrer', function (bool $exists) {
    $token = $exists ? Charge::factory()->create()->public_token : 'unknown';

    $this->get(route('public-charges.show', $token))
        ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
        ->assertHeader('Referrer-Policy', 'no-referrer');
})->with([
    'existing charge' => true,
    'unknown token' => false,
]);

test('the public page limits the accesses per minute', function () {
    $charge = Charge::factory()->create();
    $url = route('public-charges.show', $charge->public_token);

    for ($attempt = 1; $attempt <= 30; $attempt++) {
        $this->get($url)->assertOk();
    }

    $this->get($url)->assertTooManyRequests();

    $this->travel(1)->minutes();

    $this->get($url)->assertOk();
});
