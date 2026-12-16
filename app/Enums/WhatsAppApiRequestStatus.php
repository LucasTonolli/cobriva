<?php

namespace App\Enums;

/**
 * Outcome of a request sent to the WhatsApp Cloud API, derived from its
 * status_code column.
 */
enum WhatsAppApiRequestStatus: string
{
    case Succeeded = 'sucesso';
    case Failed = 'erro';
    case Unreachable = 'sem_resposta';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Succeeded => __('Succeeded'),
            self::Failed => __('With error'),
            self::Unreachable => __('No response'),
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
