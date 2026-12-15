<?php

namespace App\Enums;

/**
 * Send status shown on a charge (RN04), derived from its send attempts: a
 * pending charge without attempts is scheduled, otherwise the status is the
 * one of the latest attempt.
 */
enum ChargeSendStatus: string
{
    case Scheduled = 'agendada';
    case Sent = 'enviada';
    case Delivered = 'entregue';
    case Read = 'lida';
    case Failed = 'falhou';

    /**
     * Get the send status of a charge whose latest attempt has the given status.
     */
    public static function fromDispatch(ChargeDispatchStatus $status): self
    {
        return match ($status) {
            ChargeDispatchStatus::Sent => self::Sent,
            ChargeDispatchStatus::Delivered => self::Delivered,
            ChargeDispatchStatus::Read => self::Read,
            ChargeDispatchStatus::Failed => self::Failed,
        };
    }

    /**
     * Get the status of the attempt this send status comes from, none for a scheduled charge.
     */
    public function toDispatch(): ?ChargeDispatchStatus
    {
        return $this === self::Scheduled ? null : ChargeDispatchStatus::from($this->value);
    }

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('Scheduled'),
            self::Sent => __('Sent'),
            self::Delivered => __('Delivered'),
            self::Read => __('Read'),
            self::Failed => __('Failed'),
        };
    }

    /**
     * Get the options for a select input.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $status): array => ['value' => $status->value, 'label' => $status->label()],
            self::cases(),
        );
    }
}
