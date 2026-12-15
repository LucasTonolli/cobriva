<?php

namespace App\Enums;

/**
 * Status of one send attempt of a charge (RN04).
 */
enum ChargeDispatchStatus: string
{
    case Sent = 'enviada';
    case Delivered = 'entregue';
    case Read = 'lida';
    case Failed = 'falhou';

    /**
     * Map a message status reported by Meta's webhooks. Statuses without an equivalent give null.
     */
    public static function fromMeta(string $status): ?self
    {
        return match (strtolower($status)) {
            'sent' => self::Sent,
            'delivered' => self::Delivered,
            'read' => self::Read,
            'failed' => self::Failed,
            default => null,
        };
    }

    /**
     * Position in the progress of a message: a status never goes back to a lower one.
     * A failure ends the progress, so it ranks above every other status.
     */
    public function rank(): int
    {
        return match ($this) {
            self::Sent => 1,
            self::Delivered => 2,
            self::Read => 3,
            self::Failed => 4,
        };
    }
}
