<?php

namespace App\Models;

use App\Enums\ChargeChannel;
use App\Enums\ChargeDispatchStatus;
use App\Enums\ChargeFinancialStatus;
use App\Enums\ChargeSendStatus;
use App\Enums\ChargeStatus;
use App\Enums\PixKeyType;
use App\Support\Money;
use App\Support\PixPayload;
use Database\Factories\ChargeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * A one-off charge to a single contact (RN01), with its static Pix payload.
 *
 * @property int $id
 * @property int $contact_id
 * @property ChargeChannel $channel
 * @property int $amount_cents
 * @property string $description
 * @property Carbon $due_date
 * @property Carbon $send_date
 * @property string $send_slot
 * @property Carbon $scheduled_for
 * @property ChargeFinancialStatus $financial_status
 * @property Carbon|null $paid_at
 * @property Carbon|null $canceled_at
 * @property PixKeyType|null $pix_key_type
 * @property string|null $pix_key
 * @property string $pix_payload
 * @property string $txid
 * @property string $public_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Contact $contact
 * @property-read ChargeDispatch|null $latestDispatch
 */
#[Fillable(['contact_id', 'channel', 'amount_cents', 'description', 'due_date', 'send_date', 'send_slot', 'pix_key_type', 'pix_key'])]
class Charge extends Model
{
    /** @use HasFactory<ChargeFactory> */
    use HasFactory;

    /**
     * Length of the Pix txid (the BR Code limit).
     */
    public const int TXID_LENGTH = 25;

    /**
     * Length of the token of the public page (RN19).
     */
    public const int PUBLIC_TOKEN_LENGTH = 48;

    /**
     * The model's default values for attributes.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'financial_status' => ChargeFinancialStatus::Pending->value,
        'channel' => ChargeChannel::WhatsApp->value,
    ];

    /**
     * Give every new charge its public page token, never changed afterwards (RN19).
     */
    protected static function booted(): void
    {
        static::creating(function (Charge $charge): void {
            $charge->public_token = Str::random(self::PUBLIC_TOKEN_LENGTH);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'channel' => ChargeChannel::class,
            'amount_cents' => 'integer',
            'due_date' => 'date:Y-m-d',
            'send_date' => 'date:Y-m-d',
            'scheduled_for' => 'datetime',
            'financial_status' => ChargeFinancialStatus::class,
            'paid_at' => 'datetime',
            'canceled_at' => 'datetime',
            'pix_key_type' => PixKeyType::class,
        ];
    }

    /**
     * The contact charged, even if it was deleted later (D4).
     *
     * @return BelongsTo<Contact, $this>
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class)->withTrashed();
    }

    /**
     * The send attempts of the charge.
     *
     * @return HasMany<ChargeDispatch, $this>
     */
    public function dispatches(): HasMany
    {
        return $this->hasMany(ChargeDispatch::class);
    }

    /**
     * The most recent send attempt, which gives the send status.
     *
     * @return HasOne<ChargeDispatch, $this>
     */
    public function latestDispatch(): HasOne
    {
        return $this->hasOne(ChargeDispatch::class)->latestOfMany();
    }

    /**
     * Get the financial status shown to the user, with "overdue" derived (RN03).
     */
    public function status(): ChargeStatus
    {
        return match ($this->financial_status) {
            ChargeFinancialStatus::Paid => ChargeStatus::Paid,
            ChargeFinancialStatus::Canceled => ChargeStatus::Canceled,
            ChargeFinancialStatus::Pending => $this->due_date->toDateString() < self::today()
                ? ChargeStatus::Overdue
                : ChargeStatus::Pending,
        };
    }

    /**
     * Get the send status: the status of the latest attempt, or scheduled for a
     * pending charge without attempts. A charge paid or canceled before any send
     * attempt has none.
     */
    public function sendStatus(): ?ChargeSendStatus
    {
        if ($this->latestDispatch !== null) {
            return ChargeSendStatus::fromDispatch($this->latestDispatch->status);
        }

        return $this->isPending() ? ChargeSendStatus::Scheduled : null;
    }

    /**
     * Determine whether the charge is pending (overdue included).
     */
    public function isPending(): bool
    {
        return $this->financial_status === ChargeFinancialStatus::Pending;
    }

    /**
     * Determine whether the charge can still be edited: pending and not yet sent (RN06).
     */
    public function isEditable(): bool
    {
        return $this->isPending() && $this->latestDispatch === null;
    }

    /**
     * Determine whether the charge can be sent again: pending, with the latest attempt failed (RN08).
     */
    public function canBeResent(): bool
    {
        return $this->isPending() && $this->latestDispatch?->isFailed() === true;
    }

    /**
     * Determine whether the charge can be sent now, ahead of its schedule: pending and not yet sent (RN22).
     */
    public function canBeSentNow(): bool
    {
        return $this->isPending() && $this->latestDispatch === null;
    }

    /**
     * Move the send to this moment, outside the fixed slots if need be (RN22).
     */
    public function rescheduleToNow(): void
    {
        $now = now(self::displayTimezone());

        $this->forceFill([
            'send_date' => $now->toDateString(),
            'send_slot' => $now->format('H:i'),
            'scheduled_for' => $now->copy()->utc(),
        ])->save();
    }

    /**
     * Get the values of the template variables, formatted for the contact.
     *
     * @return array{nome: string, descricao: string, valor: string, vencimento: string}
     */
    public function messageVariables(): array
    {
        return [
            'nome' => $this->contact->name,
            'descricao' => $this->description,
            'valor' => Money::format($this->amount_cents),
            'vencimento' => $this->due_date->format('d/m/Y'),
        ];
    }

    /**
     * Record an attempt accepted by Meta or by the e-mail provider. An e-mail
     * has neither template nor wamid (RN17).
     */
    public function recordSent(?MessageTemplate $template = null, ?string $wamid = null): ChargeDispatch
    {
        return $this->recordDispatch([
            'message_template_id' => $template?->id,
            'status' => ChargeDispatchStatus::Sent,
            'wamid' => $wamid,
            'sent_at' => now(),
        ]);
    }

    /**
     * Record a failed attempt, so it can be sent again (RN08).
     */
    public function recordFailure(?MessageTemplate $template, string $errorCode, string $errorMessage): ChargeDispatch
    {
        return $this->recordDispatch([
            'message_template_id' => $template?->id,
            'status' => ChargeDispatchStatus::Failed,
            'error_code' => $errorCode,
            'error_message' => $errorMessage,
            'failed_at' => now(),
        ]);
    }

    /**
     * Determine whether the charge uses its own Pix key instead of the default one (RN20).
     */
    public function usesSpecificPixKey(): bool
    {
        return $this->pix_key !== null;
    }

    /**
     * Mark the charge as paid. Only pending charges can be paid.
     */
    public function markAsPaid(): void
    {
        $this->forceFill([
            'financial_status' => ChargeFinancialStatus::Paid,
            'paid_at' => now(),
        ])->save();
    }

    /**
     * Cancel the charge. Only pending charges can be canceled (RN07).
     */
    public function cancel(): void
    {
        $this->forceFill([
            'financial_status' => ChargeFinancialStatus::Canceled,
            'canceled_at' => now(),
        ])->save();
    }

    /**
     * Calculate when the charge is sent: send date and slot in the display
     * timezone, stored in UTC (RN10, D1).
     */
    public function schedule(): void
    {
        $this->scheduled_for = self::scheduledAt($this->send_date->toDateString(), $this->send_slot);
    }

    /**
     * Generate the static Pix payload with the charge's specific key or the
     * default one, and the receiver name and city of the settings (RN20),
     * creating the txid on the first time. The payload is stored, so later
     * changes to the settings do not affect it (RN21).
     */
    public function refreshPix(Setting $settings): void
    {
        $this->txid = $this->getAttribute('txid') ?? self::generateTxid();

        $this->pix_payload = PixPayload::generate(
            (string) ($this->pix_key ?? $settings->pix_key),
            (string) $settings->pix_receiver_name,
            (string) $settings->pix_receiver_city,
            $this->amount_cents,
            $this->txid,
        );
    }

    /**
     * Get the moment of a send date ("Y-m-d") and slot ("H:i") in the display timezone, in UTC.
     */
    public static function scheduledAt(string $sendDate, string $sendSlot): Carbon
    {
        return Carbon::createFromFormat('Y-m-d H:i', "{$sendDate} {$sendSlot}", self::displayTimezone())
            ->utc();
    }

    /**
     * Generate a random alphanumeric txid with the BR Code maximum length.
     */
    public static function generateTxid(): string
    {
        return Str::upper(Str::random(self::TXID_LENGTH));
    }

    /**
     * Filter by the financial status shown to the user.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofStatus(Builder $query, ChargeStatus $status): void
    {
        match ($status) {
            ChargeStatus::Pending => $query
                ->where('financial_status', ChargeFinancialStatus::Pending)
                ->whereDate('due_date', '>=', self::today()),
            ChargeStatus::Overdue => $query
                ->where('financial_status', ChargeFinancialStatus::Pending)
                ->whereDate('due_date', '<', self::today()),
            ChargeStatus::Paid => $query->where('financial_status', ChargeFinancialStatus::Paid),
            ChargeStatus::Canceled => $query->where('financial_status', ChargeFinancialStatus::Canceled),
        };
    }

    /**
     * Filter by the derived send status.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSendStatus(Builder $query, ChargeSendStatus $status): void
    {
        $dispatchStatus = $status->toDispatch();

        if ($dispatchStatus === null) {
            $query->where('financial_status', ChargeFinancialStatus::Pending)->whereDoesntHave('dispatches');

            return;
        }

        $query->whereHas('latestDispatch', fn (Builder $dispatch) => $dispatch->where('status', $dispatchStatus));
    }

    /**
     * Filter the charges to send now: pending, never sent, and scheduled for
     * now or earlier, the late ones included (RN15, D8).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function dueForSending(Builder $query): void
    {
        $query->where('financial_status', ChargeFinancialStatus::Pending)
            ->whereDoesntHave('dispatches')
            ->where('scheduled_for', '<=', now());
    }

    /**
     * Create a send attempt through the charge's channel and make it the latest one.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function recordDispatch(array $attributes): ChargeDispatch
    {
        $dispatch = $this->dispatches()->create(['channel' => $this->channel, ...$attributes]);
        $this->setRelation('latestDispatch', $dispatch);

        return $dispatch;
    }

    /**
     * Today's date ("Y-m-d") in the display timezone.
     */
    private static function today(): string
    {
        return now(self::displayTimezone())->toDateString();
    }

    private static function displayTimezone(): string
    {
        return (string) config('app.display_timezone');
    }
}
