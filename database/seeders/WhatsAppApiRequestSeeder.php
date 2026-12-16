<?php

namespace Database\Seeders;

use App\Models\WhatsAppApiRequest;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Fill the Cloud API request log for local development, with every operation
 * and outcome spread over the retention period. Run it explicitly:
 * php artisan db:seed --class=WhatsAppApiRequestSeeder
 */
class WhatsAppApiRequestSeeder extends Seeder
{
    private const string PHONE_NUMBER_ID = '106540352242922';

    private const string BUSINESS_ACCOUNT_ID = '102290129340398';

    private const string TEMPLATE_ID = '594425479261596';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = CarbonImmutable::now();

        $this->record($now->subDays(25), WhatsAppApiRequest::OPERATION_SUBMIT_TEMPLATE, 'POST', self::BUSINESS_ACCOUNT_ID.'/message_templates',
            ['name' => 'cobranca_v1', 'category' => 'UTILITY', 'language' => 'pt_BR', 'components' => []],
            200, ['id' => self::TEMPLATE_ID, 'status' => 'PENDING', 'category' => 'UTILITY']);

        $this->record($now->subDays(24), WhatsAppApiRequest::OPERATION_TEMPLATE_STATUS, 'GET', self::TEMPLATE_ID,
            ['fields' => 'id,name,status,category,rejected_reason'],
            200, ['id' => self::TEMPLATE_ID, 'name' => 'cobranca_v1', 'status' => 'APPROVED', 'category' => 'UTILITY']);

        foreach ([20, 14, 9, 5, 2] as $daysAgo) {
            $this->record($now->subDays($daysAgo)->subHours(3), WhatsAppApiRequest::OPERATION_SEND_TEMPLATE, 'POST', self::PHONE_NUMBER_ID.'/messages',
                $this->messageBody(),
                200, ['messaging_product' => 'whatsapp', 'contacts' => [['input' => '5511912345678', 'wa_id' => '5511912345678']], 'messages' => [['id' => 'wamid.'.base64_encode(Str::random(30))]]]);
        }

        $this->record($now->subDays(7), WhatsAppApiRequest::OPERATION_SEND_TEMPLATE, 'POST', self::PHONE_NUMBER_ID.'/messages',
            $this->messageBody(),
            404, ['error' => ['message' => '(#132001) Template name does not exist in the translation', 'type' => 'OAuthException', 'code' => 132001, 'fbtrace_id' => 'AbCdEf']],
            '(#132001) Template name does not exist in the translation');

        $this->record($now->subDays(4), WhatsAppApiRequest::OPERATION_SEND_TEMPLATE, 'POST', self::PHONE_NUMBER_ID.'/messages',
            $this->messageBody(),
            null, null, 'Could not reach the WhatsApp Cloud API.');

        $this->record($now->subHour(), WhatsAppApiRequest::OPERATION_CONNECTION_CHECK, 'GET', self::PHONE_NUMBER_ID,
            ['fields' => 'display_phone_number,verified_name,quality_rating'],
            200, ['display_phone_number' => '+55 11 90000-0000', 'verified_name' => 'Cobriva', 'quality_rating' => 'GREEN', 'id' => self::PHONE_NUMBER_ID]);

        $this->record($now->subHour(), WhatsAppApiRequest::OPERATION_CONNECTION_CHECK, 'GET', self::BUSINESS_ACCOUNT_ID,
            ['fields' => 'id,name'],
            200, ['id' => self::BUSINESS_ACCOUNT_ID, 'name' => 'Cobriva']);
    }

    /**
     * @param  array<string, mixed>  $requestBody
     * @param  array<string, mixed>|null  $responseBody
     */
    private function record(CarbonImmutable $sentAt, string $operation, string $method, string $endpoint, array $requestBody, ?int $statusCode, ?array $responseBody, ?string $error = null): void
    {
        $request = WhatsAppApiRequest::query()->create([
            'operation' => $operation,
            'method' => $method,
            'endpoint' => $endpoint,
            'request_body' => $requestBody,
            'status_code' => $statusCode,
            'response_body' => $responseBody,
            'duration_ms' => $statusCode === null ? 10_000 : random_int(120, 900),
            'error' => $error,
        ]);

        $request->forceFill(['created_at' => $sentAt, 'updated_at' => $sentAt])->save();
    }

    /**
     * @return array<string, mixed>
     */
    private function messageBody(): array
    {
        return [
            'messaging_product' => 'whatsapp',
            'recipient_type' => 'individual',
            'to' => '5511912345678',
            'type' => 'template',
            'template' => [
                'name' => 'cobranca_v1',
                'language' => ['code' => 'pt_BR'],
                'components' => [
                    ['type' => 'body', 'parameters' => [
                        ['type' => 'text', 'text' => 'Maria'],
                        ['type' => 'text', 'text' => 'Aluguel'],
                        ['type' => 'text', 'text' => 'R$ 1.234,56'],
                        ['type' => 'text', 'text' => '20/12/2026'],
                    ]],
                    ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => Str::random(40)]]],
                ],
            ],
        ];
    }
}
