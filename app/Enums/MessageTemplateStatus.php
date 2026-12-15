<?php

namespace App\Enums;

/**
 * Status of a message template version, mirrored from Meta after the submission.
 */
enum MessageTemplateStatus: string
{
    case Draft = 'rascunho';
    case UnderReview = 'em_analise';
    case Approved = 'aprovado';
    case Rejected = 'rejeitado';
    case Paused = 'pausado';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draft => __('Draft'),
            self::UnderReview => __('Under review'),
            self::Approved => __('Approved'),
            self::Rejected => __('Rejected'),
            self::Paused => __('Paused'),
        };
    }

    /**
     * Map a status returned by Meta. Statuses without an equivalent give null.
     */
    public static function fromMeta(string $status): ?self
    {
        return match (strtoupper($status)) {
            'PENDING', 'IN_APPEAL' => self::UnderReview,
            'APPROVED' => self::Approved,
            'REJECTED' => self::Rejected,
            'PAUSED', 'DISABLED' => self::Paused,
            default => null,
        };
    }
}
