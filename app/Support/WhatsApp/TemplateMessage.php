<?php

namespace App\Support\WhatsApp;

/**
 * A template message to be sent to one recipient.
 */
final readonly class TemplateMessage
{
    /**
     * @param  string  $to  Recipient phone number in E.164 (e.g. +5511912345678).
     * @param  list<string>  $bodyParameters  Values of the body placeholders, in order ({{1}}, {{2}}…).
     * @param  string  $buttonUrlParameter  Value of the {{1}} placeholder of the URL button.
     */
    public function __construct(
        public string $to,
        public string $templateName,
        public array $bodyParameters,
        public string $buttonUrlParameter,
    ) {}
}
