<?php

use App\Models\WhatsAppApiRequest;
use App\Support\WhatsApp\CloudApiWhatsAppGateway;
use App\Support\WhatsApp\TemplateDefinition;
use App\Support\WhatsApp\TemplateMessage;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Http\Client\Request;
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

function cloudGateway(): WhatsAppGateway
{
    return app(WhatsAppGateway::class);
}

function chargeMessage(): TemplateMessage
{
    return new TemplateMessage(
        to: '+5511912345678',
        templateName: 'cobranca_v1',
        bodyParameters: ['Maria', 'Aluguel', 'R$ 1.234,56', '20/12/2026'],
        buttonUrlParameter: 'public-token-123',
    );
}

/**
 * Catch the WhatsAppException thrown by the callback.
 */
function catchWhatsAppException(Closure $callback): WhatsAppException
{
    try {
        $callback();
    } catch (WhatsAppException $exception) {
        return $exception;
    }

    throw new RuntimeException('No WhatsAppException was thrown.');
}

it('resolves the Cloud API gateway with the cloud driver', function () {
    expect(cloudGateway())->toBeInstanceOf(CloudApiWhatsAppGateway::class);
});

it('refuses to resolve the Cloud API gateway without credentials', function () {
    config(['services.whatsapp.access_token' => null]);

    cloudGateway();
})->throws(InvalidArgumentException::class, 'access_token');

it('sends a template message and returns the wamid', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response([
            'messaging_product' => 'whatsapp',
            'contacts' => [['input' => '5511912345678', 'wa_id' => '5511912345678']],
            'messages' => [['id' => 'wamid.HBgN123']],
        ]),
    ]);

    $sent = cloudGateway()->sendTemplate(chargeMessage());

    expect($sent->wamid)->toBe('wamid.HBgN123');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://graph.facebook.com/v27.0/1111/messages'
        && $request->hasHeader('Authorization', 'Bearer test-token')
        && $request->data() === [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '5511912345678',
            'type' => 'template',
            'template' => [
                'name' => 'cobranca_v1',
                'language' => ['code' => 'pt_BR'],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => [
                            ['type' => 'text', 'text' => 'Maria'],
                            ['type' => 'text', 'text' => 'Aluguel'],
                            ['type' => 'text', 'text' => 'R$ 1.234,56'],
                            ['type' => 'text', 'text' => '20/12/2026'],
                        ],
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [['type' => 'text', 'text' => 'public-token-123']],
                    ],
                ],
            ],
        ]);
});

it('submits a utility template in pt_BR with examples and the URL button', function () {
    Http::fake([
        'graph.facebook.com/v27.0/2222/message_templates' => Http::response([
            'id' => '594425479261596',
            'status' => 'PENDING',
            'category' => 'UTILITY',
        ]),
    ]);

    $status = cloudGateway()->submitTemplate(new TemplateDefinition(
        name: 'cobranca_v1',
        body: 'Olá, {{1}}! Sua cobrança de {{2}} vence em {{3}}.',
        bodyExamples: ['Maria', 'R$ 1.234,56', '20/12/2026'],
        buttonText: 'Acessar cobrança',
        buttonUrl: 'https://cobriva.test/c/{{1}}',
        buttonUrlExample: 'https://cobriva.test/c/exemplo',
    ));

    expect($status->id)->toBe('594425479261596')
        ->and($status->status)->toBe('PENDING')
        ->and($status->category)->toBe('UTILITY')
        ->and($status->rejectionReason)->toBeNull();
    Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
        && $request->url() === 'https://graph.facebook.com/v27.0/2222/message_templates'
        && $request->data() === [
            'name' => 'cobranca_v1',
            'category' => 'UTILITY',
            'language' => 'pt_BR',
            'components' => [
                [
                    'type' => 'BODY',
                    'text' => 'Olá, {{1}}! Sua cobrança de {{2}} vence em {{3}}.',
                    'example' => ['body_text' => [['Maria', 'R$ 1.234,56', '20/12/2026']]],
                ],
                [
                    'type' => 'BUTTONS',
                    'buttons' => [[
                        'type' => 'URL',
                        'text' => 'Acessar cobrança',
                        'url' => 'https://cobriva.test/c/{{1}}',
                        'example' => ['https://cobriva.test/c/exemplo'],
                    ]],
                ],
            ],
        ]);
});

it('returns the status, category and rejection reason of a template', function () {
    Http::fake([
        'graph.facebook.com/v27.0/594425479261596*' => Http::response([
            'id' => '594425479261596',
            'name' => 'cobranca_v1',
            'status' => 'REJECTED',
            'category' => 'MARKETING',
            'rejected_reason' => 'INVALID_FORMAT',
        ]),
    ]);

    $status = cloudGateway()->templateStatus('594425479261596');

    expect($status->id)->toBe('594425479261596')
        ->and($status->status)->toBe('REJECTED')
        ->and($status->category)->toBe('MARKETING')
        ->and($status->rejectionReason)->toBe('INVALID_FORMAT');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://graph.facebook.com/v27.0/594425479261596?fields=id%2Cname%2Cstatus%2Ccategory%2Crejected_reason');
});

it('returns no rejection reason when Meta reports NONE', function () {
    Http::fake([
        'graph.facebook.com/v27.0/594425479261596*' => Http::response([
            'id' => '594425479261596',
            'status' => 'APPROVED',
            'category' => 'UTILITY',
            'rejected_reason' => 'NONE',
        ]),
    ]);

    $status = cloudGateway()->templateStatus('594425479261596');

    expect($status->status)->toBe('APPROVED')
        ->and($status->rejectionReason)->toBeNull();
});

it('throws a permanent exception with the Meta error on a 4xx response', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response([
            'error' => [
                'message' => '(#132001) Template name does not exist in the translation',
                'type' => 'OAuthException',
                'code' => 132001,
                'fbtrace_id' => 'AbCdEf',
            ],
        ], 404),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect($exception->isTransient())->toBeFalse()
        ->and($exception->httpStatus)->toBe(404)
        ->and($exception->errorCode)->toBe(132001)
        ->and($exception->getMessage())->toBe('(#132001) Template name does not exist in the translation');
});

it('throws a transient exception on a 5xx response', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response([
            'error' => ['message' => 'An unknown error occurred', 'code' => 1],
        ], 500),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect($exception->isTransient())->toBeTrue()
        ->and($exception->httpStatus)->toBe(500);
});

it('throws a transient exception on a timeout', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::failedConnection(),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect($exception->isTransient())->toBeTrue()
        ->and($exception->httpStatus)->toBeNull();
});

it('throws a transient exception when Meta throttles the request', function (int $httpStatus, int $errorCode) {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response([
            'error' => ['message' => 'Rate limit hit', 'code' => $errorCode],
        ], $httpStatus),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect($exception->isTransient())->toBeTrue()
        ->and($exception->errorCode)->toBe($errorCode);
})->with([
    'HTTP 429' => [429, 130429],
    'throttling code on HTTP 400' => [400, 130429],
    'application request limit' => [400, 4],
]);

it('throws a permanent exception when a successful response lacks the wamid', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response(['messaging_product' => 'whatsapp']),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect($exception->isTransient())->toBeFalse();
});

it('records a successful request in the log, without the access token', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response(['messages' => [['id' => 'wamid.HBgN123']]]),
    ]);

    cloudGateway()->sendTemplate(chargeMessage());

    $logged = WhatsAppApiRequest::query()->sole();
    expect($logged->operation)->toBe(WhatsAppApiRequest::OPERATION_SEND_TEMPLATE)
        ->and($logged->method)->toBe('POST')
        ->and($logged->endpoint)->toBe('1111/messages')
        ->and($logged->status_code)->toBe(200)
        ->and($logged->request_body['to'])->toBe('5511912345678')
        ->and($logged->response_body)->toBe(['messages' => [['id' => 'wamid.HBgN123']]])
        ->and($logged->duration_ms)->toBeGreaterThanOrEqual(0)
        ->and($logged->error)->toBeNull()
        ->and(json_encode($logged->getAttributes()))->not->toContain('test-token');
});

it('records a request Meta rejected, with the Meta error', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response([
            'error' => ['message' => '(#132001) Template name does not exist in the translation', 'code' => 132001],
        ], 404),
    ]);

    catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    $logged = WhatsAppApiRequest::query()->sole();
    expect($logged->status_code)->toBe(404)
        ->and($logged->response_body['error']['code'])->toBe(132001)
        ->and($logged->error)->toBe('(#132001) Template name does not exist in the translation');
});

it('records a request that never reached Meta', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::failedConnection(),
    ]);

    catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    $logged = WhatsAppApiRequest::query()->sole();
    expect($logged->status_code)->toBeNull()
        ->and($logged->response_body)->toBeNull()
        ->and($logged->error)->toBe('Could not reach the WhatsApp Cloud API.');
});

it('keeps a non-JSON response body as raw text', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111/messages' => Http::response('Bad Gateway', 502),
    ]);

    catchWhatsAppException(fn () => cloudGateway()->sendTemplate(chargeMessage()));

    expect(WhatsAppApiRequest::query()->sole()->response_body)->toBe(['raw' => 'Bad Gateway']);
});

it('checks the connection by reading the number and the account, without sending anything', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111*' => Http::response([
            'display_phone_number' => '+55 11 91234-5678',
            'verified_name' => 'Cobriva',
            'quality_rating' => 'GREEN',
            'id' => '1111',
        ]),
        'graph.facebook.com/v27.0/2222*' => Http::response(['id' => '2222', 'name' => 'Cobriva WABA']),
    ]);

    $check = cloudGateway()->checkConnection();

    expect($check->displayPhoneNumber)->toBe('+55 11 91234-5678')
        ->and($check->verifiedName)->toBe('Cobriva')
        ->and($check->qualityRating)->toBe('GREEN')
        ->and($check->businessAccountName)->toBe('Cobriva WABA');
    Http::assertSentCount(2);
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://graph.facebook.com/v27.0/1111?fields=display_phone_number%2Cverified_name%2Cquality_rating');
    Http::assertSent(fn (Request $request): bool => $request->method() === 'GET'
        && $request->url() === 'https://graph.facebook.com/v27.0/2222?fields=id%2Cname');
    expect(WhatsAppApiRequest::query()->pluck('operation')->all())
        ->toBe([WhatsAppApiRequest::OPERATION_CONNECTION_CHECK, WhatsAppApiRequest::OPERATION_CONNECTION_CHECK]);
});

it('fails the connection check with the Meta error when the token is invalid', function () {
    Http::fake([
        'graph.facebook.com/v27.0/1111*' => Http::response([
            'error' => ['message' => 'Invalid OAuth access token.', 'type' => 'OAuthException', 'code' => 190],
        ], 401),
    ]);

    $exception = catchWhatsAppException(fn () => cloudGateway()->checkConnection());

    expect($exception->errorCode)->toBe(190)
        ->and($exception->getMessage())->toBe('Invalid OAuth access token.');
});
