<?php

namespace App\Enums;

/**
 * Send status shown on a charge (RN04), derived from its send attempts. Until
 * sending exists, a pending charge is always scheduled.
 */
enum ChargeSendStatus: string
{
    case Scheduled = 'agendada';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Scheduled => __('Scheduled'),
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
