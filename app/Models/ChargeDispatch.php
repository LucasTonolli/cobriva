<?php

namespace App\Models;

use App\Enums\ChargeChannel;
use App\Enums\ChargeDispatchStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ChargeDispatchFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One send attempt of a charge. A resend creates a new attempt (RN08).
 *
 * @property int $id
 * @property int $charge_id
 * @property ChargeChannel $channel
 * @property int|null $message_template_id Null for e-mail
 * @property ChargeDispatchStatus $status
 * @property string|null $wamid
 * @property string|null $error_code
 * @property string|null $error_message
 * @property CarbonImmutable|null $sent_at
 * @property CarbonImmutable|null $delivered_at
 * @property CarbonImmutable|null $read_at
 * @property CarbonImmutable|null $failed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Charge $charge
 * @property-read MessageTemplate|null $messageTemplate
 */
#[Fillable(['channel', 'message_template_id', 'status', 'wamid', 'error_code', 'error_message', 'sent_at', 'failed_at'])]
class ChargeDispatch extends Model
{
    /** @use HasFactory<ChargeDispatchFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => ChargeChannel::class,
            'status' => ChargeDispatchStatus::class,
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'read_at' => 'datetime',
            'failed_at' => 'datetime',
        ];
    }

    /**
     * The charge sent.
     *
     * @return BelongsTo<Charge, $this>
     */
    public function charge(): BelongsTo
    {
        return $this->belongsTo(Charge::class);
    }

    /**
     * The template version used in the attempt, kept for history.
     *
     * @return BelongsTo<MessageTemplate, $this>
     */
    public function messageTemplate(): BelongsTo
    {
        return $this->belongsTo(MessageTemplate::class);
    }

    /**
     * Determine whether the attempt failed.
     */
    public function isFailed(): bool
    {
        return $this->status === ChargeDispatchStatus::Failed;
    }

    /**
     * Apply a message status reported by Meta's webhooks. Statuses may arrive
     * late, out of order or repeated: the time of each one is kept once, and the
     * status only moves forward, so a late "delivered" never overwrites "read".
     * A failure is always recorded, and nothing replaces it afterwards.
     */
    public function applyMetaStatus(
        ChargeDispatchStatus $status,
        CarbonImmutable $at,
        ?string $errorCode = null,
        ?string $errorMessage = null,
    ): void {
        $timestampColumn = match ($status) {
            ChargeDispatchStatus::Sent => 'sent_at',
            ChargeDispatchStatus::Delivered => 'delivered_at',
            ChargeDispatchStatus::Read => 'read_at',
            ChargeDispatchStatus::Failed => 'failed_at',
        };

        if ($this->getAttribute($timestampColumn) === null) {
            $this->setAttribute($timestampColumn, $at);
        }

        if ($status->rank() > $this->status->rank()) {
            $this->status = $status;

            if ($status === ChargeDispatchStatus::Failed) {
                $this->error_code = $errorCode;
                $this->error_message = $errorMessage;
            }
        }

        $this->save();
    }
}
