<?php

use App\Models\ChargeDispatch;
use App\Models\Contact;
use App\Models\InboundMessage;
use App\Models\User;
use App\Models\WebhookEvent;

/**
 * The fixtures' sender: a mobile that WhatsApp identifies without the ninth digit.
 */
const INBOUND_PHONE = '+5511991234567';

beforeEach(function () {
    config(['services.whatsapp.app_secret' => WEBHOOK_APP_SECRET]);
});

/**
 * The inbound_text fixture with some fields of its message changed.
 *
 * @param  array<string, mixed>  $message
 */
function inboundText(array $message): string
{
    $payload = json_decode(webhookFixture('inbound_text'), true);

    foreach ($message as $key => $value) {
        data_set($payload, "entry.0.changes.0.value.messages.0.{$key}", $value);
    }

    return (string) json_encode($payload);
}

describe('association with the contact', function () {
    test('a text message is recorded from the contact, matching without the ninth digit', function () {
        $contact = Contact::factory()->create(['phone' => INBOUND_PHONE]);

        postWebhook(webhookFixture('inbound_text'))->assertOk();

        expect(InboundMessage::query()->sole())
            ->contact_id->toBe($contact->id)
            ->from_phone->toBe(INBOUND_PHONE)
            ->wamid->toBe('wamid.HBgMNTUxMTkxMjM0NTY3FQIAEhggNEZCMTI3QjQ1RDlBMjg4QzgyRkQ4NzJBMTdDNzVBRjUA')
            ->type->toBe('text')
            ->body->toBe('Oi! Já paguei pelo Pix.')
            ->caption->toBeNull()
            ->seen_at->toBeNull()
            ->and(InboundMessage::query()->sole()->received_at->getTimestamp())->toBe(1773576100);
    });

    test('a message sent with the ninth digit is recorded from the contact', function () {
        $contact = Contact::factory()->create(['phone' => INBOUND_PHONE]);

        postWebhook(inboundText(['from' => '5511991234567']))->assertOk();

        expect(InboundMessage::query()->sole())
            ->contact_id->toBe($contact->id)
            ->from_phone->toBe(INBOUND_PHONE);
    });

    test('a message from an unknown number is not linked', function () {
        Contact::factory()->create(['phone' => '+5511987654321']);

        postWebhook(webhookFixture('inbound_text'))->assertOk();

        expect(InboundMessage::query()->sole())
            ->contact_id->toBeNull()
            ->from_phone->toBe(INBOUND_PHONE);
    });

    test('a message from a deleted contact is not linked to it', function () {
        Contact::factory()->trashed()->create(['phone' => INBOUND_PHONE]);

        postWebhook(webhookFixture('inbound_text'))->assertOk();

        expect(InboundMessage::query()->sole()->contact_id)->toBeNull();
    });

    test('a message goes to the active contact when a deleted one had the same number', function () {
        Contact::factory()->trashed()->create(['phone' => INBOUND_PHONE]);
        $active = Contact::factory()->create(['phone' => INBOUND_PHONE]);

        postWebhook(webhookFixture('inbound_text'))->assertOk();

        expect(InboundMessage::query()->sole()->contact_id)->toBe($active->id);
    });
});

test('media is recorded only as its type and caption', function (string $fixture, string $type, ?string $caption) {
    postWebhook(webhookFixture($fixture))->assertOk();

    expect(InboundMessage::query()->sole())
        ->type->toBe($type)
        ->body->toBeNull()
        ->caption->toBe($caption);
})->with([
    'image with caption' => ['inbound_image', 'image', 'Comprovante do Pix'],
    'document without caption' => ['inbound_document', 'document', null],
]);

test('media is shown by its type label and caption', function () {
    $image = InboundMessage::factory()->media('image', 'Comprovante do Pix')->make();
    $audio = InboundMessage::factory()->media('audio')->make();
    $unknown = InboundMessage::factory()->media('unsupported')->make();

    expect($image->preview())->toBe('Imagem recebida: Comprovante do Pix')
        ->and($audio->preview())->toBe('Áudio recebido')
        ->and($unknown->typeLabel())->toBe('Mensagem de tipo não suportado recebida');
});

describe('idempotency', function () {
    test('a message Meta sends again is recorded once', function () {
        postWebhook(webhookFixture('inbound_text'))->assertOk();
        InboundMessage::query()->sole()->forceFill(['seen_at' => now()])->save();

        postWebhook(webhookFixture('inbound_text'))->assertOk();

        expect(InboundMessage::query()->count())->toBe(1)
            ->and(InboundMessage::query()->sole()->seen_at)->not->toBeNull()
            ->and(WebhookEvent::query()->whereNull('processed_at')->count())->toBe(0);
    });

    test('statuses and messages in the same change are both applied', function () {
        $status = json_decode(webhookFixture('status_read'), true);
        $payload = json_decode(webhookFixture('inbound_text'), true);
        $payload['entry'][0]['changes'][0]['value']['statuses'] = $status['entry'][0]['changes'][0]['value']['statuses'];
        $dispatch = ChargeDispatch::factory()->create(['wamid' => $status['entry'][0]['changes'][0]['value']['statuses'][0]['id']]);

        postWebhook((string) json_encode($payload))->assertOk();

        expect($dispatch->fresh()->read_at)->not->toBeNull()
            ->and(InboundMessage::query()->count())->toBe(1);
    });
});

describe('linking earlier messages', function () {
    beforeEach(function () {
        $this->actingAs(User::factory()->create());
    });

    test('creating a contact links the unlinked messages from its number', function () {
        $withoutNinth = InboundMessage::factory()->unregistered('+551191234567')->create();
        $withNinth = InboundMessage::factory()->unregistered(INBOUND_PHONE)->create();
        $other = InboundMessage::factory()->unregistered('+5511987654321')->create();

        $this->post(route('contacts.store'), [
            'name' => 'Maria Silva',
            'phone' => '(11) 99123-4567',
            'email' => '',
        ])->assertSessionHasNoErrors();

        $contact = Contact::query()->sole();
        expect($withoutNinth->fresh()->contact_id)->toBe($contact->id)
            ->and($withNinth->fresh()->contact_id)->toBe($contact->id)
            ->and($other->fresh()->contact_id)->toBeNull();
    });

    test('changing the phone links the unlinked messages from the new number', function () {
        $contact = Contact::factory()->create(['phone' => '+5511987654321']);
        $kept = InboundMessage::factory()->for($contact)->create();
        $unlinked = InboundMessage::factory()->unregistered(INBOUND_PHONE)->create();

        $this->put(route('contacts.update', $contact), [
            'name' => $contact->name,
            'phone' => '(11) 99123-4567',
            'email' => '',
        ])->assertSessionHasNoErrors();

        expect($unlinked->fresh()->contact_id)->toBe($contact->id)
            ->and($kept->fresh()->contact_id)->toBe($contact->id);
    });

    test('restoring a contact links the messages received while it was deleted', function () {
        $contact = Contact::factory()->trashed()->create(['phone' => INBOUND_PHONE]);
        $linkedBefore = InboundMessage::factory()->for($contact)->create();
        postWebhook(webhookFixture('inbound_text'));
        $receivedWhileDeleted = InboundMessage::query()->whereNull('contact_id')->sole();

        $this->patch(route('contacts.restore', $contact))->assertSessionHasNoErrors();

        expect($receivedWhileDeleted->fresh()->contact_id)->toBe($contact->id)
            ->and($linkedBefore->fresh()->contact_id)->toBe($contact->id);
    });

    test('messages linked to another contact are left alone', function () {
        $deleted = Contact::factory()->trashed()->create(['phone' => INBOUND_PHONE]);
        $message = InboundMessage::factory()->for($deleted)->create();

        $this->post(route('contacts.store'), [
            'name' => 'Maria Silva',
            'phone' => '(11) 99123-4567',
            'email' => '',
        ])->assertSessionHasNoErrors();

        expect($message->fresh()->contact_id)->toBe($deleted->id);
    });
});
