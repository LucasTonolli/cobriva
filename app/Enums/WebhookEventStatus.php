<?php

namespace App\Enums;

/**
 * Processing status of a webhook received from Meta, derived from its
 * processed_at and error columns.
 */
enum WebhookEventStatus: string
{
    case Processed = 'processado';
    case Pending = 'pendente';
    case Failed = 'erro';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Processed => __('Processed'),
            self::Pending => __('Pending'),
            self::Failed => __('With error'),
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
