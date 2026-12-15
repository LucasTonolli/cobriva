<?php

use App\Enums\ChargeChannel;
use App\Enums\ChargeDispatchStatus;
use App\Jobs\SendCharge;
use App\Mail\ChargeMail;
use App\Models\Charge;
use App\Models\ChargeDispatch;
use App\Models\Contact;
use App\Models\MessageTemplate;
use App\Support\WhatsApp\FakeWhatsAppGateway;
use App\Support\WhatsApp\TemplateMessage;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;

function sendingGateway(): FakeWhatsAppGateway
{
    return app(WhatsAppGateway::class);
}

/**
 * A pending charge sent at 09:00 in São Paulo (12:00 UTC) on the given date.
 *
 * @param  array<string, mixed>  $attributes
 */
function chargeScheduledAt(string $sendDate = '2027-03-15', array $attributes = []): Charge
{
    return Charge::factory()->create([
        'send_date' => $sendDate,
        'send_slot' => '09:00',
        ...$attributes,
    ]);
}

test('a charge is sent at its slot with the active template, formatted values and the public token', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    $template = MessageTemplate::factory()->active()->create([
        'body' => 'Olá, {{nome}}! {{descricao}}: {{valor}}, vence em {{vencimento}}. Obrigado.',
    ]);
    $contact = Contact::factory()->create(['name' => 'Maria Silva', 'phone' => '+5511912345678']);
    $charge = chargeScheduledAt(attributes: [
        'contact_id' => $contact->id,
        'description' => 'Aluguel de março',
        'amount_cents' => 123456,
        'due_date' => '2027-03-20',
    ]);

    $this->artisan('charges:send-due')->assertSuccessful();

    sendingGateway()->assertTemplateMessageSent(fn (TemplateMessage $message) => $message->to === '+5511912345678'
        && $message->templateName === $template->name
        && $message->bodyParameters === ['Maria Silva', 'Aluguel de março', 'R$ 1.234,56', '20/03/2027']
        && $message->buttonUrlParameter === $charge->public_token);

    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Sent)
        ->and($dispatch->wamid)->toStartWith('wamid.fake.')
        ->and($dispatch->message_template_id)->toBe($template->id)
        ->and($dispatch->sent_at?->toIso8601String())->toBe(now()->toIso8601String());
});

test('the template values follow the order of the variables in the body', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create([
        'body' => 'Vence em {{vencimento}} o valor de {{valor}}, {{nome}}.',
    ]);
    chargeScheduledAt(attributes: [
        'contact_id' => Contact::factory()->create(['name' => 'João'])->id,
        'amount_cents' => 5,
        'due_date' => '2027-04-01',
    ]);

    $this->artisan('charges:send-due');

    sendingGateway()->assertTemplateMessageSent(fn (TemplateMessage $message) => $message->bodyParameters === ['01/04/2027', 'R$ 0,05', 'João']);
});

test('a charge is not sent before its slot', function () {
    $this->travelTo(Carbon::parse('2027-03-15 11:59', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    $this->artisan('charges:send-due');

    sendingGateway()->assertNothingSent();
    expect($charge->dispatches()->exists())->toBeFalse();
});

test('a late charge is sent on the next run', function () {
    $this->travelTo(Carbon::parse('2027-03-16 15:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    $this->artisan('charges:send-due');

    expect($charge->dispatches()->sole()->status)->toBe(ChargeDispatchStatus::Sent);
});

test('paid and canceled charges are not sent', function (string $state) {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    Charge::factory()->{$state}()->create(['send_date' => '2027-03-15', 'send_slot' => '09:00']);

    $this->artisan('charges:send-due');

    sendingGateway()->assertNothingSent();
    expect(ChargeDispatch::query()->exists())->toBeFalse();
})->with(['paid', 'canceled']);

test('running the command again does not send a charge twice', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    $this->artisan('charges:send-due');
    $this->artisan('charges:send-due');

    expect(sendingGateway()->sentMessages())->toHaveCount(1)
        ->and($charge->dispatches()->count())->toBe(1);
});

test('a repeated job does not send a charge twice', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    // Both queued by overlapping runs, before either was processed.
    $first = new SendCharge($charge);
    $second = new SendCharge($charge);
    dispatch_sync($first);
    dispatch_sync($second);

    expect(sendingGateway()->sentMessages())->toHaveCount(1)
        ->and($charge->dispatches()->count())->toBe(1);
});

test('a job does nothing while another one holds the lock of the charge', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();
    $lock = cache()->lock("charges:{$charge->id}:send", 120);
    $lock->get();

    dispatch_sync(new SendCharge($charge));
    $lock->release();

    sendingGateway()->assertNothingSent();
    expect($charge->dispatches()->exists())->toBeFalse();
});

test('without an approved active template the send fails without calling Meta', function (?string $templateState) {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));

    if ($templateState === 'paused') {
        MessageTemplate::factory()->paused()->create(['is_active' => true]);
    } elseif ($templateState === 'approved, not active') {
        MessageTemplate::factory()->approved()->create();
    }

    $charge = chargeScheduledAt();

    $this->artisan('charges:send-due');

    sendingGateway()->assertNothingSent();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe(SendCharge::NO_ACTIVE_TEMPLATE)
        ->and($dispatch->error_message)->toBe('Não há template ativo aprovado.')
        ->and($dispatch->failed_at)->not->toBeNull();
})->with([
    'no template' => [null],
    'approved, not active' => ['approved, not active'],
    'active template paused' => ['paused'],
]);

test('a transient error releases the job to try again, without recording an attempt', function (int $attempt, int $delay) {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();
    sendingGateway()->failNextWith(WhatsAppException::transient('Service unavailable.', 503));
    $job = (new SendCharge($charge))->withFakeQueueInteractions();
    $job->job->attempts = $attempt;

    $job->handle(sendingGateway());

    $job->assertReleased(delay: $delay);
    expect($charge->dispatches()->exists())->toBeFalse();
})->with([
    'first attempt' => [1, 30],
    'second attempt' => [2, 120],
]);

test('a transient error on the last attempt records the failure', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();
    sendingGateway()->failNextWith(WhatsAppException::transient('Service unavailable.', 503));
    $job = (new SendCharge($charge))->withFakeQueueInteractions();
    $job->job->attempts = SendCharge::MAX_ATTEMPTS;

    $job->handle(sendingGateway());

    $job->assertNotReleased();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe('503')
        ->and($dispatch->error_message)->toBe('Service unavailable.');
});

test('a permanent error records the failure at once', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();
    sendingGateway()->failNextWith(WhatsAppException::permanent('Recipient phone number not in allowed list.', 400, 131030));
    $job = (new SendCharge($charge))->withFakeQueueInteractions();

    $job->handle(sendingGateway());

    $job->assertNotReleased();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe('131030')
        ->and($dispatch->error_message)->toBe('Recipient phone number not in allowed list.');
});

test('an unexpected error records the failure, so the charge can be sent again', function () {
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    (new SendCharge($charge))->failed(new RuntimeException('Worker timed out.'));

    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe('unexpected_error');
});

test('a resend creates a new attempt only while the failed attempt is still the latest', function () {
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();
    $failed = ChargeDispatch::factory()->for($charge)->failed()->create();

    dispatch_sync(new SendCharge($charge, $failed->id));
    dispatch_sync(new SendCharge($charge, $failed->id));

    expect(sendingGateway()->sentMessages())->toHaveCount(1)
        ->and($charge->dispatches()->pluck('status')->all())->toBe([ChargeDispatchStatus::Failed, ChargeDispatchStatus::Sent]);
});

test('the send runs hourly from 09:00 to 18:00 in São Paulo', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event) => str_contains((string) $event->command, 'charges:send-due'));

    expect($events)->toHaveCount(1)
        ->and($events->first()->expression)->toBe('0 9-18 * * *')
        ->and($events->first()->timezone)->toBe('America/Sao_Paulo')
        ->and($events->first()->withoutOverlapping)->toBeTrue();
});

test('an e-mail charge is sent at its slot to the contact, without a WhatsApp template', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    Mail::fake();
    $contact = Contact::factory()->create(['email' => 'maria@example.com']);
    $charge = chargeScheduledAt(attributes: ['contact_id' => $contact->id, 'channel' => ChargeChannel::Email]);

    $this->artisan('charges:send-due');

    Mail::assertSent(ChargeMail::class, fn (ChargeMail $mail) => $mail->hasTo('maria@example.com') && $mail->charge->is($charge));
    sendingGateway()->assertNothingSent();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->channel)->toBe(ChargeChannel::Email)
        ->and($dispatch->status)->toBe(ChargeDispatchStatus::Sent)
        ->and($dispatch->message_template_id)->toBeNull()
        ->and($dispatch->wamid)->toBeNull()
        ->and($dispatch->sent_at)->not->toBeNull();
});

test('a WhatsApp attempt records its channel', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    MessageTemplate::factory()->active()->create();
    $charge = chargeScheduledAt();

    $this->artisan('charges:send-due');

    expect($charge->dispatches()->sole()->channel)->toBe(ChargeChannel::WhatsApp);
});

test('an e-mail charge fails when the contact no longer has an e-mail', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    Mail::fake();
    $charge = chargeScheduledAt(attributes: ['channel' => ChargeChannel::Email]);
    $charge->contact->update(['email' => null]);

    $this->artisan('charges:send-due');

    Mail::assertNothingSent();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe(SendCharge::CONTACT_WITHOUT_EMAIL)
        ->and($dispatch->error_message)->toBe('O contato não tem e-mail.');
});

test('an e-mail refused by the provider fails at once', function () {
    $this->travelTo(Carbon::parse('2027-03-15 12:00', 'UTC'));
    Mail::extend('refusing', fn () => new class extends AbstractTransport
    {
        protected function doSend(SentMessage $message): void
        {
            throw new TransportException('Mailbox unavailable.');
        }

        public function __toString(): string
        {
            return 'refusing://';
        }
    });
    config(['mail.mailers.refusing' => ['transport' => 'refusing'], 'mail.default' => 'refusing']);
    $charge = chargeScheduledAt(attributes: ['channel' => ChargeChannel::Email]);
    $job = (new SendCharge($charge))->withFakeQueueInteractions();

    $job->handle(sendingGateway());

    $job->assertNotReleased();
    $dispatch = $charge->dispatches()->sole();
    expect($dispatch->status)->toBe(ChargeDispatchStatus::Failed)
        ->and($dispatch->error_code)->toBe(SendCharge::MAIL_ERROR)
        ->and($dispatch->error_message)->toBe('Mailbox unavailable.');
});

test('a failed e-mail is sent again as a new e-mail attempt', function () {
    Mail::fake();
    $charge = Charge::factory()->email()->create();
    $failed = ChargeDispatch::factory()->for($charge)->email()->failed()->create();

    dispatch_sync(new SendCharge($charge, $failed->id));

    Mail::assertSentCount(1);
    expect($charge->latestDispatch()->first()?->status)->toBe(ChargeDispatchStatus::Sent)
        ->and($charge->latestDispatch()->first()?->channel)->toBe(ChargeChannel::Email);
});
