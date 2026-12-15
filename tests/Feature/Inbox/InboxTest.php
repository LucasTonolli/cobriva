<?php

use App\Models\Contact;
use App\Models\InboundMessage;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests cannot see the inbox', function () {
    $contact = Contact::factory()->create();

    $this->get(route('inbox.index'))->assertRedirect(route('login'));
    $this->get(route('inbox.contact', $contact))->assertRedirect(route('login'));
    $this->get(route('inbox.unregistered', '5511991234567'))->assertRedirect(route('login'));
});

test('the inbox groups the messages by contact, newest conversation first', function () {
    $this->freezeTime();
    $ana = Contact::factory()->create(['name' => 'Ana', 'phone' => '+5511911111111']);
    $bruno = Contact::factory()->trashed()->create(['name' => 'Bruno', 'phone' => '+5511922222222']);

    InboundMessage::factory()->for($ana)->seen()->create(['received_at' => now()->subHours(5)]);
    InboundMessage::factory()->for($ana)->create(['body' => 'Paguei!', 'received_at' => now()->subHours(3)]);
    InboundMessage::factory()->for($bruno)->seen()->media('image', 'Comprovante')->create(['received_at' => now()->subHours(4)]);
    InboundMessage::factory()->unregistered('+5511933333333')->create(['received_at' => now()->subHour()]);
    InboundMessage::factory()->unregistered('+5511933333333')->media('audio')->create(['received_at' => now()->subMinutes(30)]);

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('inbox/Index')
            ->has('conversations', 3)
            ->where('conversations.0', [
                'contact_id' => null,
                'name' => null,
                'phone' => '+5511933333333',
                'is_deleted' => false,
                'last_message' => 'Áudio recebido',
                'last_received_at' => now()->subMinutes(30)->toIso8601String(),
                'unread_count' => 2,
            ])
            ->where('conversations.1.contact_id', $ana->id)
            ->where('conversations.1.name', 'Ana')
            ->where('conversations.1.last_message', 'Paguei!')
            ->where('conversations.1.unread_count', 1)
            ->where('conversations.2.contact_id', $bruno->id)
            ->where('conversations.2.is_deleted', true)
            ->where('conversations.2.last_message', 'Imagem recebida: Comprovante')
            ->where('conversations.2.unread_count', 0)
            ->where('inboxUnreadCount', 3));
});

test('opening a contact conversation shows it in order and marks it as seen', function () {
    $this->freezeTime();
    $contact = Contact::factory()->create(['name' => 'Ana']);
    $old = InboundMessage::factory()->for($contact)->seen()->create(['received_at' => now()->subDay()]);
    $new = InboundMessage::factory()->for($contact)->media('document')->create(['received_at' => now()->subHour()]);
    $other = InboundMessage::factory()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.contact', $contact))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('inbox/Show')
            ->where('conversation.name', 'Ana')
            ->where('conversation.phone', $contact->phone)
            ->has('messages', 2)
            ->where('messages.0.id', $old->id)
            ->where('messages.0.is_new', false)
            ->where('messages.1', [
                'id' => $new->id,
                'type' => 'document',
                'type_label' => 'Documento recebido',
                'body' => null,
                'caption' => null,
                'received_at' => now()->subHour()->toIso8601String(),
                'is_new' => true,
            ])
            ->where('inboxUnreadCount', 1));

    expect($new->fresh()->seen_at)->not->toBeNull()
        ->and($other->fresh()->seen_at)->toBeNull();
});

test('the conversation of a deleted contact can be opened', function () {
    $contact = Contact::factory()->trashed()->create();
    InboundMessage::factory()->for($contact)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.contact', $contact))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversation.is_deleted', true)
            ->has('messages', 1));
});

test('opening an unregistered conversation marks only its messages as seen', function () {
    $message = InboundMessage::factory()->unregistered('+5511933333333')->create();
    $other = InboundMessage::factory()->unregistered('+5511944444444')->create();

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.unregistered', '5511933333333'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversation', [
                'contact_id' => null,
                'name' => null,
                'phone' => '+5511933333333',
                'is_deleted' => false,
            ])
            ->has('messages', 1)
            ->where('messages.0.is_new', true)
            ->where('inboxUnreadCount', 1));

    expect($message->fresh()->seen_at)->not->toBeNull()
        ->and($other->fresh()->seen_at)->toBeNull();
});

test('a number without unregistered messages has no conversation', function () {
    $contact = Contact::factory()->create(['phone' => '+5511933333333']);
    InboundMessage::factory()->for($contact)->create();

    $this->actingAs(User::factory()->create())
        ->get(route('inbox.unregistered', '5511933333333'))
        ->assertNotFound();
});

test('every page shows the unread count', function () {
    InboundMessage::factory()->count(2)->create();
    InboundMessage::factory()->seen()->create();

    $this->actingAs(User::factory()->create())
        ->get(route('charges.index'))
        ->assertInertia(fn (Assert $page) => $page->where('inboxUnreadCount', 2));
});
