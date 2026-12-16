<?php

namespace App\Support\WhatsApp;

use App\Models\WhatsAppApiRequest;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * WhatsApp Cloud API client (Graph API), with the API version pinned in configuration.
 *
 * It does not retry: retrying transient failures is the caller's decision (D9).
 * Every request is recorded in the WhatsAppApiRequest log, without the access token.
 */
final class CloudApiWhatsAppGateway implements WhatsAppGateway
{
    /**
     * Meta error codes that mean throttling, even when the HTTP status is 400.
     *
     * @var list<int>
     */
    private const array THROTTLING_ERROR_CODES = [4, 80007, 130429];

    private const string TEMPLATE_CATEGORY = 'UTILITY';

    /**
     * @param  array{base_url: string, graph_version: string, access_token: ?string, phone_number_id: ?string, business_account_id: ?string, language: string, timeout: int}  $config
     */
    public function __construct(private readonly array $config)
    {
        foreach (['access_token', 'phone_number_id', 'business_account_id'] as $key) {
            if (blank($config[$key] ?? null)) {
                throw new InvalidArgumentException("WhatsApp Cloud API credential [{$key}] is not configured.");
            }
        }
    }

    public function sendTemplate(TemplateMessage $message): SentMessage
    {
        $response = $this->send(WhatsAppApiRequest::OPERATION_SEND_TEMPLATE, 'post', "{$this->config['phone_number_id']}/messages", [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => ltrim($message->to, '+'),
            'type' => 'template',
            'template' => [
                'name' => $message->templateName,
                'language' => ['code' => $this->config['language']],
                'components' => [
                    [
                        'type' => 'body',
                        'parameters' => array_map(
                            fn (string $value): array => ['type' => 'text', 'text' => $value],
                            $message->bodyParameters,
                        ),
                    ],
                    [
                        'type' => 'button',
                        'sub_type' => 'url',
                        'index' => '0',
                        'parameters' => [['type' => 'text', 'text' => $message->buttonUrlParameter]],
                    ],
                ],
            ],
        ]);

        $wamid = $response->json('messages.0.id');

        if (! is_string($wamid) || $wamid === '') {
            throw $this->unexpectedResponse($response);
        }

        return new SentMessage($wamid);
    }

    public function submitTemplate(TemplateDefinition $template): TemplateStatus
    {
        $response = $this->send(WhatsAppApiRequest::OPERATION_SUBMIT_TEMPLATE, 'post', "{$this->config['business_account_id']}/message_templates", [
            'name' => $template->name,
            'category' => self::TEMPLATE_CATEGORY,
            'language' => $this->config['language'],
            'components' => [
                [
                    'type' => 'BODY',
                    'text' => $template->body,
                    'example' => ['body_text' => [$template->bodyExamples]],
                ],
                [
                    'type' => 'BUTTONS',
                    'buttons' => [[
                        'type' => 'URL',
                        'text' => $template->buttonText,
                        'url' => $template->buttonUrl,
                        'example' => [$template->buttonUrlExample],
                    ]],
                ],
            ],
        ]);

        return $this->toTemplateStatus($response);
    }

    public function templateStatus(string $templateId): TemplateStatus
    {
        $response = $this->send(WhatsAppApiRequest::OPERATION_TEMPLATE_STATUS, 'get', $templateId, [
            'fields' => 'id,name,status,category,rejected_reason',
        ]);

        return $this->toTemplateStatus($response);
    }

    public function checkConnection(): ConnectionCheck
    {
        $phone = $this->send(WhatsAppApiRequest::OPERATION_CONNECTION_CHECK, 'get', (string) $this->config['phone_number_id'], [
            'fields' => 'display_phone_number,verified_name,quality_rating',
        ]);
        $account = $this->send(WhatsAppApiRequest::OPERATION_CONNECTION_CHECK, 'get', (string) $this->config['business_account_id'], [
            'fields' => 'id,name',
        ]);

        $displayPhoneNumber = $phone->json('display_phone_number');
        $verifiedName = $phone->json('verified_name');
        $qualityRating = $phone->json('quality_rating');
        $accountName = $account->json('name');

        if (! is_string($displayPhoneNumber) || ! is_string($verifiedName)) {
            throw $this->unexpectedResponse($phone);
        }

        if (! is_string($accountName)) {
            throw $this->unexpectedResponse($account);
        }

        return new ConnectionCheck(
            displayPhoneNumber: $displayPhoneNumber,
            verifiedName: $verifiedName,
            qualityRating: is_string($qualityRating) && $qualityRating !== '' ? $qualityRating : null,
            businessAccountName: $accountName,
        );
    }

    /**
     * Send the request, record it in the log and turn every failure into a WhatsAppException.
     *
     * @param  'get'|'post'  $method
     * @param  array<string, mixed>  $data
     */
    private function send(string $operation, string $method, string $path, array $data): Response
    {
        $startedAt = hrtime(true);

        try {
            $response = $this->request()->{$method}($path, $data);
        } catch (ConnectionException $exception) {
            Log::warning('WhatsApp Cloud API connection failed', ['path' => $path]);

            $failure = WhatsAppException::transient('Could not reach the WhatsApp Cloud API.', previous: $exception);
            $this->record($operation, $method, $path, $data, $startedAt, null, $failure->getMessage());

            throw $failure;
        }

        $failure = $response->failed() ? $this->requestFailed($response, $path) : null;
        $this->record($operation, $method, $path, $data, $startedAt, $response, $failure?->getMessage());

        if ($failure !== null) {
            throw $failure;
        }

        return $response;
    }

    /**
     * Record the request in the log. A failure to record never breaks the call.
     *
     * @param  array<string, mixed>  $data
     */
    private function record(string $operation, string $method, string $path, array $data, int $startedAt, ?Response $response, ?string $error): void
    {
        try {
            WhatsAppApiRequest::query()->create([
                'operation' => $operation,
                'method' => strtoupper($method),
                'endpoint' => $path,
                'request_body' => $data,
                'status_code' => $response?->status(),
                'response_body' => $response === null ? null : $this->responseBody($response),
                'duration_ms' => intdiv(hrtime(true) - $startedAt, 1_000_000),
                'error' => $error,
            ]);
        } catch (Throwable $exception) {
            report($exception);
        }
    }

    /**
     * The decoded JSON body, or the raw body when Meta did not answer with JSON.
     *
     * @return array<array-key, mixed>|null
     */
    private function responseBody(Response $response): ?array
    {
        $json = $response->json();

        if (is_array($json)) {
            return $json;
        }

        return $response->body() === '' ? null : ['raw' => $response->body()];
    }

    private function request(): PendingRequest
    {
        return Http::baseUrl(rtrim($this->config['base_url'], '/').'/'.$this->config['graph_version'])
            ->withToken((string) $this->config['access_token'])
            ->acceptJson()
            ->asJson()
            ->timeout($this->config['timeout']);
    }

    private function requestFailed(Response $response, string $path): WhatsAppException
    {
        $status = $response->status();
        $errorCode = $response->json('error.code');
        $errorCode = is_numeric($errorCode) ? (int) $errorCode : null;
        $message = $response->json('error.message');
        $message = is_string($message) && $message !== '' ? $message : "WhatsApp Cloud API returned HTTP {$status}.";

        Log::warning('WhatsApp Cloud API request failed', [
            'path' => $path,
            'status' => $status,
            'error_code' => $errorCode,
        ]);

        $isTransient = $response->serverError()
            || $status === 429
            || in_array($errorCode, self::THROTTLING_ERROR_CODES, true);

        return new WhatsAppException($message, $isTransient, $status, $errorCode);
    }

    private function toTemplateStatus(Response $response): TemplateStatus
    {
        $id = $response->json('id');
        $status = $response->json('status');

        if (! is_string($id) || $id === '' || ! is_string($status) || $status === '') {
            throw $this->unexpectedResponse($response);
        }

        $category = $response->json('category');
        $rejectionReason = $response->json('rejected_reason');

        return new TemplateStatus(
            id: $id,
            status: $status,
            category: is_string($category) ? $category : null,
            rejectionReason: is_string($rejectionReason) && ! in_array($rejectionReason, ['', 'NONE'], true) ? $rejectionReason : null,
        );
    }

    private function unexpectedResponse(Response $response): WhatsAppException
    {
        return WhatsAppException::permanent('Unexpected response from the WhatsApp Cloud API.', $response->status());
    }
}
