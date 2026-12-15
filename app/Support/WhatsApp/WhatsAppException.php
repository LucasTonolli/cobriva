<?php

namespace App\Support\WhatsApp;

use RuntimeException;
use Throwable;

/**
 * A failed call to the WhatsApp Cloud API.
 *
 * Transient failures (timeout, 5xx, rate limit) may be retried. Permanent ones may not (D9).
 */
final class WhatsAppException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly bool $transient,
        public readonly ?int $httpStatus = null,
        public readonly ?int $errorCode = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function transient(string $message, ?int $httpStatus = null, ?int $errorCode = null, ?Throwable $previous = null): self
    {
        return new self($message, true, $httpStatus, $errorCode, $previous);
    }

    public static function permanent(string $message, ?int $httpStatus = null, ?int $errorCode = null, ?Throwable $previous = null): self
    {
        return new self($message, false, $httpStatus, $errorCode, $previous);
    }

    public function isTransient(): bool
    {
        return $this->transient;
    }
}
