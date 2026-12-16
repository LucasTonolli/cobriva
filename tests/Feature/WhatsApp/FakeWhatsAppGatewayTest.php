<?php

use App\Models\WhatsAppApiRequest;
use App\Support\WhatsApp\FakeWhatsAppGateway;
use App\Support\WhatsApp\TemplateDefinition;
use App\Support\WhatsApp\TemplateMessage;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;

function fakeGateway(): FakeWhatsAppGateway
{
    return app(WhatsAppGateway::class);
}

function fakeTemplateMessage(string $to = '+5511912345678'): TemplateMessage
{
    return new TemplateMessage($to, 'cobranca_v1', ['Maria', 'R$ 10,00'], 'public-token');
}

function fakeTemplateDefinition(): TemplateDefinition
{
    return new TemplateDefinition(
        name: 'cobranca_v1',
        body: 'Olá, {{1}}! Valor: {{2}}.',
        bodyExamples: ['Maria', 'R$ 10,00'],
        buttonText: 'Acessar cobrança',
        buttonUrl: 'https://cobriva.test/c/{{1}}',
        buttonUrlExample: 'https://cobriva.test/c/exemplo',
    );
}

it('is the gateway resolved by default, as a single instance', function () {
    expect(app(WhatsAppGateway::class))
        ->toBeInstanceOf(FakeWhatsAppGateway::class)
        ->toBe(app(WhatsAppGateway::class));
});

it('rejects an unknown driver', function () {
    config(['services.whatsapp.driver' => 'smtp']);

    app(WhatsAppGateway::class);
})->throws(InvalidArgumentException::class, 'smtp');

it('records sent messages without calling Meta', function () {
    $message = fakeTemplateMessage();

    $sent = fakeGateway()->sendTemplate($message);

    expect($sent->wamid)->toStartWith('wamid.fake.')
        ->and(fakeGateway()->sentMessages())->toBe([$message]);
    fakeGateway()->assertTemplateMessageSent(fn (TemplateMessage $sent): bool => $sent->to === '+5511912345678');
});

it('starts with nothing sent', function () {
    fakeGateway()->assertNothingSent();

    expect(fakeGateway()->sentMessages())->toBe([]);
});

it('records submitted templates as pending', function () {
    $template = fakeTemplateDefinition();

    $status = fakeGateway()->submitTemplate($template);

    expect($status->id)->toBe('fake-template-1')
        ->and($status->status)->toBe('PENDING')
        ->and($status->category)->toBe('UTILITY')
        ->and(fakeGateway()->submittedTemplates())->toBe([$template]);
});

it('returns the status set by the test, to simulate a review by Meta', function () {
    $submitted = fakeGateway()->submitTemplate(fakeTemplateDefinition());
    fakeGateway()->setTemplateStatus($submitted->id, 'REJECTED', 'INVALID_FORMAT');

    $status = fakeGateway()->templateStatus($submitted->id);

    expect($status->status)->toBe('REJECTED')
        ->and($status->rejectionReason)->toBe('INVALID_FORMAT')
        ->and(fakeGateway()->statusChecks())->toBe([$submitted->id]);
});

it('throws a permanent exception for an unknown template', function () {
    fakeGateway()->templateStatus('unknown');
})->throws(WhatsAppException::class);

it('reports unknown templates as approved when configured for local use', function () {
    $status = (new FakeWhatsAppGateway(approvesUnknownTemplates: true))->templateStatus('fake-template-7');

    expect($status->id)->toBe('fake-template-7')
        ->and($status->status)->toBe('APPROVED')
        ->and($status->category)->toBe('UTILITY');
});

it('throws the configured failure once, then works again', function () {
    $failure = WhatsAppException::transient('Timeout');
    fakeGateway()->failNextWith($failure);

    expect(fn () => fakeGateway()->sendTemplate(fakeTemplateMessage()))->toThrow($failure);

    expect(fakeGateway()->sentMessages())->toBe([])
        ->and(fakeGateway()->sendTemplate(fakeTemplateMessage())->wamid)->toStartWith('wamid.fake.');
});

it('gives every message a wamid of its own, even across gateway instances', function () {
    $first = (new FakeWhatsAppGateway)->sendTemplate(fakeTemplateMessage());
    $second = (new FakeWhatsAppGateway)->sendTemplate(fakeTemplateMessage());

    expect($first->wamid)->not->toBe($second->wamid);
});

it('answers the connection check without logging any request', function () {
    fakeGateway()->sendTemplate(fakeTemplateMessage());
    $check = fakeGateway()->checkConnection();

    expect($check->verifiedName)->toBe('Cobriva (teste)')
        ->and(WhatsAppApiRequest::query()->count())->toBe(0);
});

it('fails the connection check when told to', function () {
    fakeGateway()->failNextWith(WhatsAppException::permanent('Invalid OAuth access token.', 401, 190));

    fakeGateway()->checkConnection();
})->throws(WhatsAppException::class, 'Invalid OAuth access token.');
