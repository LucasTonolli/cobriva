<?php

use App\Models\Contact;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * A payload that passes every validation rule, with optional overrides.
 *
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function validContact(array $overrides = []): array
{
    return [
        'name' => 'Maria Souza',
        'phone' => '(11) 91234-5678',
        'email' => 'maria@example.com',
        ...$overrides,
    ];
}

test('the contacts page lists the active contacts by name', function () {
    Contact::factory()->create(['name' => 'Bruno']);
    Contact::factory()->create(['name' => 'Ana']);
    Contact::factory()->trashed()->create(['name' => 'Carla']);

    $this->actingAs(User::factory()->create())
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('contacts/Index')
            ->where('status', 'active')
            ->has('contacts', 2)
            ->where('contacts.0.name', 'Ana')
            ->where('contacts.1.name', 'Bruno'),
        );
});

test('the contacts page lists only the deleted contacts on request', function () {
    Contact::factory()->create(['name' => 'Ana']);
    Contact::factory()->trashed()->create(['name' => 'Carla']);

    $this->actingAs(User::factory()->create())
        ->get(route('contacts.index', ['status' => 'deleted']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('status', 'deleted')
            ->has('contacts', 1)
            ->where('contacts.0.name', 'Carla'),
        );
});

test('guests cannot change contacts', function (string $method, string $routeName) {
    $contact = Contact::factory()->create();

    $this->{$method}(route($routeName, $contact), validContact())
        ->assertRedirect(route('login'));

    expect(Contact::sole()->is($contact))->toBeTrue()
        ->and($contact->fresh()?->trashed())->toBeFalse();
})->with([
    'create' => ['post', 'contacts.store'],
    'update' => ['put', 'contacts.update'],
    'delete' => ['delete', 'contacts.destroy'],
    'restore' => ['patch', 'contacts.restore'],
]);

test('a contact is created with the phone in E.164 and the e-mail in lowercase', function (string $phone) {
    $this->actingAs(User::factory()->create())
        ->from(route('contacts.index'))
        ->post(route('contacts.store'), validContact([
            'name' => '  Maria Souza ',
            'phone' => $phone,
            'email' => ' Maria@Example.COM ',
        ]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('contacts.index'))
        ->assertInertiaFlash('toast.message', 'Contato criado.');

    $contact = Contact::sole();

    expect($contact->name)->toBe('Maria Souza')
        ->and($contact->phone)->toBe('+5511912345678')
        ->and($contact->email)->toBe('maria@example.com');
})->with([
    'masked' => '(11) 91234-5678',
    'digits only' => '11912345678',
    'with country code' => '+55 11 91234-5678',
]);

test('a contact can be created without an e-mail', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact(['email' => '']))
        ->assertSessionHasNoErrors();

    expect(Contact::sole()->email)->toBeNull();
});

test('a contact is updated', function () {
    $contact = Contact::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('contacts.index'))
        ->put(route('contacts.update', $contact), validContact(['phone' => '21 98765-4321', 'email' => null]))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('contacts.index'))
        ->assertInertiaFlash('toast.message', 'Contato atualizado.');

    $contact->refresh();

    expect($contact->name)->toBe('Maria Souza')
        ->and($contact->phone)->toBe('+5521987654321')
        ->and($contact->email)->toBeNull();
});

test('name and phone are required', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), ['name' => '', 'phone' => '', 'email' => ''])
        ->assertSessionHasErrors([
            'name' => 'O campo nome é obrigatório.',
            'phone' => 'O campo telefone é obrigatório.',
        ]);

    expect(Contact::count())->toBe(0);
});

test('the name has at most 100 characters', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact(['name' => str_repeat('a', 101)]))
        ->assertSessionHasErrors(['name' => 'O campo nome não pode ser superior a 100 caracteres.']);
});

test('the phone must be a Brazilian mobile number with area code', function (string $phone) {
    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact(['phone' => $phone]))
        ->assertSessionHasErrors(['phone' => 'Informe um celular brasileiro com DDD.']);

    expect(Contact::count())->toBe(0);
})->with([
    'landline' => '(11) 3123-4567',
    'without area code' => '91234-5678',
    'foreign number' => '+1 415 555 2671',
    'letters' => '(11) 9123A-5678',
]);

test('the e-mail must be valid', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact(['email' => 'maria@']))
        ->assertSessionHasErrors(['email' => 'Informe um e-mail válido.']);
});

test('the phone cannot be used by another active contact', function () {
    Contact::factory()->create(['phone' => '+5511912345678']);
    $other = Contact::factory()->create(['phone' => '+5511987654321']);

    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact(['phone' => '11 91234-5678']))
        ->assertSessionHasErrors(['phone' => 'Já existe um contato com este telefone.']);

    $this->put(route('contacts.update', $other), validContact(['phone' => '11 91234-5678']))
        ->assertSessionHasErrors(['phone' => 'Já existe um contato com este telefone.']);

    expect(Contact::count())->toBe(2)
        ->and($other->fresh()?->phone)->toBe('+5511987654321');
});

test('a contact can be updated keeping its own phone', function () {
    $contact = Contact::factory()->create(['phone' => '+5511912345678']);

    $this->actingAs(User::factory()->create())
        ->put(route('contacts.update', $contact), validContact(['name' => 'Novo nome']))
        ->assertSessionHasNoErrors();

    expect($contact->fresh()?->name)->toBe('Novo nome');
});

test('the phone of a deleted contact can be reused', function () {
    Contact::factory()->trashed()->create(['phone' => '+5511912345678']);

    $this->actingAs(User::factory()->create())
        ->post(route('contacts.store'), validContact())
        ->assertSessionHasNoErrors();

    expect(Contact::withTrashed()->where('phone', '+5511912345678')->count())->toBe(2);
});

test('the database refuses two active contacts with the same phone', function () {
    Contact::factory()->trashed()->create(['phone' => '+5511912345678']);
    Contact::factory()->create(['phone' => '+5511912345678']);

    expect(fn () => Contact::factory()->create(['phone' => '+5511912345678']))
        ->toThrow(UniqueConstraintViolationException::class);
});

test('the database refuses restoring a contact whose phone is in use', function () {
    $deleted = Contact::factory()->trashed()->create(['phone' => '+5511912345678']);
    Contact::factory()->create(['phone' => '+5511912345678']);

    expect(fn () => $deleted->restore())
        ->toThrow(UniqueConstraintViolationException::class);
});

test('deleting a contact keeps it as soft deleted', function () {
    $contact = Contact::factory()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('contacts.index'))
        ->delete(route('contacts.destroy', $contact))
        ->assertRedirect(route('contacts.index'))
        ->assertInertiaFlash('toast.message', 'Contato excluído.');

    $this->assertSoftDeleted($contact);
});

test('a deleted contact is restored', function () {
    $contact = Contact::factory()->trashed()->create();

    $this->actingAs(User::factory()->create())
        ->from(route('contacts.index', ['status' => 'deleted']))
        ->patch(route('contacts.restore', $contact))
        ->assertRedirect(route('contacts.index', ['status' => 'deleted']))
        ->assertInertiaFlash('toast.message', 'Contato restaurado.');

    $this->assertNotSoftDeleted($contact);
});

test('restoring is blocked when another active contact uses the phone', function () {
    $deleted = Contact::factory()->trashed()->create(['phone' => '+5511912345678']);
    Contact::factory()->create(['phone' => '+5511912345678']);

    $this->actingAs(User::factory()->create())
        ->patch(route('contacts.restore', $deleted))
        ->assertInertiaFlash('toast.type', 'error')
        ->assertInertiaFlash('toast.message', 'Outro contato ativo já usa este telefone.');

    $this->assertSoftDeleted($deleted);
});
