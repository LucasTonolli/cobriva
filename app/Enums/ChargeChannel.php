<?php

namespace App\Enums;

/**
 * Channel a charge is sent through (RN16).
 */
enum ChargeChannel: string
{
    case WhatsApp = 'whatsapp';
    case Email = 'email';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::WhatsApp => __('WhatsApp'),
            self::Email => __('E-mail'),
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
            fn (self $channel): array => ['value' => $channel->value, 'label' => $channel->label()],
            self::cases(),
        );
    }
}
