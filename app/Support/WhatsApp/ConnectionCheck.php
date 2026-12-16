<?php

namespace App\Support\WhatsApp;

/**
 * What Meta returns about the configured number and WhatsApp Business account,
 * proving the credentials work.
 */
final readonly class ConnectionCheck
{
    /**
     * @param  string|null  $qualityRating  Meta quality rating of the number, e.g. GREEN, YELLOW or RED.
     */
    public function __construct(
        public string $displayPhoneNumber,
        public string $verifiedName,
        public ?string $qualityRating,
        public string $businessAccountName,
    ) {}
}
