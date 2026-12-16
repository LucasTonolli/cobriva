<?php

namespace App\Models;

use App\Enums\WhatsAppApiRequestStatus;
use Carbon\CarbonImmutable;
use Database\Factories\WhatsAppApiRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

/**
 * A request sent to the WhatsApp Cloud API, with the response Meta gave, kept
 * for debugging and pruned after a while, like the webhook log (D6). It never
 * holds the access token.
 *
 * @property int $id
 * @property string $operation One of the OPERATION_* constants
 * @property string $method
 * @property string $endpoint Graph API path, without the base URL and the version
 * @property array<string, mixed>|null $request_body The JSON body, or the query of a GET
 * @property int|null $status_code Null when Meta could not be reached
 * @property array<string, mixed>|null $response_body
 * @property int $duration_ms
 * @property string|null $error
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Table('whatsapp_api_requests')]
#[Fillable(['operation', 'method', 'endpoint', 'request_body', 'status_code', 'response_body', 'duration_ms', 'error'])]
class WhatsAppApiRequest extends Model
{
    /** @use HasFactory<WhatsAppApiRequestFactory> */
    use HasFactory, MassPrunable;

    /**
     * Days a request is kept before it is pruned (D6).
     */
    public const int RETENTION_DAYS = 30;

    public const string OPERATION_SEND_TEMPLATE = 'send_template';

    public const string OPERATION_SUBMIT_TEMPLATE = 'submit_template';

    public const string OPERATION_TEMPLATE_STATUS = 'template_status';

    public const string OPERATION_CONNECTION_CHECK = 'connection_check';

    /**
     * The outcome: no status code means Meta was not reached.
     */
    public function status(): WhatsAppApiRequestStatus
    {
        return match (true) {
            $this->status_code === null => WhatsAppApiRequestStatus::Unreachable,
            $this->status_code >= 200 && $this->status_code < 300 => WhatsAppApiRequestStatus::Succeeded,
            default => WhatsAppApiRequestStatus::Failed,
        };
    }

    /**
     * The operation shown in the interface.
     */
    public function operationLabel(): string
    {
        return match ($this->operation) {
            self::OPERATION_SEND_TEMPLATE => __('Charge sending'),
            self::OPERATION_SUBMIT_TEMPLATE => __('Template submission'),
            self::OPERATION_TEMPLATE_STATUS => __('Template status'),
            self::OPERATION_CONNECTION_CHECK => __('Connection test'),
            default => $this->operation,
        };
    }

    /**
     * Get the requests old enough to be pruned.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        return self::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Filter by outcome.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofStatus(Builder $query, WhatsAppApiRequestStatus $status): void
    {
        match ($status) {
            WhatsAppApiRequestStatus::Unreachable => $query->whereNull('status_code'),
            WhatsAppApiRequestStatus::Succeeded => $query->whereBetween('status_code', [200, 299]),
            WhatsAppApiRequestStatus::Failed => $query->whereNotNull('status_code')->whereNotBetween('status_code', [200, 299]),
        };
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'request_body' => 'array',
            'status_code' => 'integer',
            'response_body' => 'array',
            'duration_ms' => 'integer',
        ];
    }
}
