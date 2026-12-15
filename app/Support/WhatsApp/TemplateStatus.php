<?php

namespace App\Support\WhatsApp;

/**
 * State of a template on Meta, with the raw values Meta returns.
 */
final readonly class TemplateStatus
{
    /**
     * @param  string  $status  Meta status, e.g. PENDING, APPROVED, REJECTED or PAUSED.
     * @param  string|null  $category  Meta category, e.g. UTILITY or MARKETING.
     */
    public function __construct(
        public string $id,
        public string $status,
        public ?string $category = null,
        public ?string $rejectionReason = null,
    ) {}
}
