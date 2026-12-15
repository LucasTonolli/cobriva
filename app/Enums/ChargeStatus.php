<?php

namespace App\Enums;

/**
 * Financial status shown to the user (RN03): the stored status plus the
 * derived "overdue" for pending charges past their due date.
 */
enum ChargeStatus: string
{
    case Pending = 'pendente';
    case Overdue = 'vencida';
    case Paid = 'paga';
    case Canceled = 'cancelada';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Pending => __('Pending'),
            self::Overdue => __('Overdue'),
            self::Paid => __('Paid'),
            self::Canceled => __('Canceled'),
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
