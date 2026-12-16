<?php

namespace App\Support\WhatsApp;

use Closure;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use PHPUnit\Framework\Assert;

/**
 * In-memory gateway used by default locally and in tests: it never calls Meta.
 *
 * It records every call for inspection, and lets tests set template statuses and failures.
 */
final class FakeWhatsAppGateway implements WhatsAppGateway
{
    /** @var list<TemplateMessage> */
    private array $sentMessages = [];

    /** @var list<TemplateDefinition> */
    private array $submittedTemplates = [];

    /** @var list<string> */
    private array $statusChecks = [];

    /** @var array<string, TemplateStatus> */
    private array $templateStatuses = [];

    /** @var list<WhatsAppException> */
    private array $pendingFailures = [];

    /**
     * @param  bool  $approvesUnknownTemplates  Report unknown templates as approved instead of failing.
     *                                          Used locally, where each request gets a new fake and the
     *                                          submitted templates are forgotten, to simulate Meta's approval.
     */
    public function __construct(private readonly bool $approvesUnknownTemplates = false) {}

    public function sendTemplate(TemplateMessage $message): SentMessage
    {
        $this->throwPendingFailure();

        $this->sentMessages[] = $message;

        $this->log('Fake WhatsApp template message sent', [
            'template' => $message->templateName,
            'to_last_digits' => substr($message->to, -4),
        ]);

        // Unique across processes, like Meta's ids: the wamid column is unique.
        return new SentMessage('wamid.fake.'.Str::uuid());
    }

    public function submitTemplate(TemplateDefinition $template): TemplateStatus
    {
        $this->throwPendingFailure();

        $this->submittedTemplates[] = $template;
        $id = 'fake-template-'.count($this->submittedTemplates);

        $this->log('Fake WhatsApp template submitted', ['template' => $template->name, 'id' => $id]);

        return $this->templateStatuses[$id] = new TemplateStatus($id, 'PENDING', 'UTILITY');
    }

    public function templateStatus(string $templateId): TemplateStatus
    {
        $this->throwPendingFailure();

        $this->statusChecks[] = $templateId;

        if (! isset($this->templateStatuses[$templateId]) && $this->approvesUnknownTemplates) {
            return new TemplateStatus($templateId, 'APPROVED', 'UTILITY');
        }

        return $this->templateStatuses[$templateId]
            ?? throw WhatsAppException::permanent("Template [{$templateId}] does not exist.", 400, 100);
    }

    public function checkConnection(): ConnectionCheck
    {
        $this->throwPendingFailure();

        return new ConnectionCheck(
            displayPhoneNumber: '+55 11 90000-0000',
            verifiedName: 'Cobriva (teste)',
            qualityRating: 'GREEN',
            businessAccountName: 'Cobriva (teste)',
        );
    }

    /**
     * Set the status that the next status checks of a template return, e.g. to simulate an approval.
     */
    public function setTemplateStatus(string $templateId, string $status, ?string $rejectionReason = null, ?string $category = 'UTILITY'): void
    {
        $this->templateStatuses[$templateId] = new TemplateStatus($templateId, $status, $category, $rejectionReason);
    }

    /**
     * Make the next call, whatever the operation, throw the given exception.
     */
    public function failNextWith(WhatsAppException $exception): void
    {
        $this->pendingFailures[] = $exception;
    }

    /**
     * @return list<TemplateMessage>
     */
    public function sentMessages(): array
    {
        return $this->sentMessages;
    }

    /**
     * @return list<TemplateDefinition>
     */
    public function submittedTemplates(): array
    {
        return $this->submittedTemplates;
    }

    /**
     * @return list<string>
     */
    public function statusChecks(): array
    {
        return $this->statusChecks;
    }

    /**
     * Assert that a template message was sent, optionally one matching the filter.
     *
     * @param  (Closure(TemplateMessage): bool)|null  $filter
     */
    public function assertTemplateMessageSent(?Closure $filter = null): void
    {
        $matching = $filter === null
            ? $this->sentMessages
            : array_filter($this->sentMessages, $filter);

        Assert::assertNotEmpty($matching, 'The expected WhatsApp template message was not sent.');
    }

    public function assertNothingSent(): void
    {
        Assert::assertEmpty($this->sentMessages, 'Unexpected WhatsApp template messages were sent.');
    }

    /**
     * Log the call locally, so development shows what would have been sent. Silent in tests.
     *
     * @param  array<string, string>  $context
     */
    private function log(string $message, array $context): void
    {
        if (! app()->runningUnitTests()) {
            Log::info($message, $context);
        }
    }

    private function throwPendingFailure(): void
    {
        $failure = array_shift($this->pendingFailures);

        if ($failure !== null) {
            throw $failure;
        }
    }
}
