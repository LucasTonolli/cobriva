<?php

namespace App\Support\WhatsApp;

/**
 * A message accepted by Meta.
 */
final readonly class SentMessage
{
    public function __construct(public string $wamid) {}
}
