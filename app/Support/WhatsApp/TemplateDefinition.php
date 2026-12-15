<?php

namespace App\Support\WhatsApp;

/**
 * A template to be submitted to Meta: body text and one URL button.
 */
final readonly class TemplateDefinition
{
    /**
     * @param  string  $body  Body text using Meta's positional placeholders ({{1}}, {{2}}…).
     * @param  list<string>  $bodyExamples  One example value per body placeholder, in order.
     * @param  string  $buttonUrl  URL of the button, ending with the {{1}} placeholder.
     * @param  string  $buttonUrlExample  Full example URL, with the placeholder replaced.
     */
    public function __construct(
        public string $name,
        public string $body,
        public array $bodyExamples,
        public string $buttonText,
        public string $buttonUrl,
        public string $buttonUrlExample,
    ) {}
}
