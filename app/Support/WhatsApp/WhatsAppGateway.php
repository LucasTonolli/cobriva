<?php

namespace App\Support\WhatsApp;

/**
 * Client of the WhatsApp Cloud API (Meta). Every call to Meta goes through this contract.
 */
interface WhatsAppGateway
{
    /**
     * Send a template message.
     *
     * @throws WhatsAppException
     */
    public function sendTemplate(TemplateMessage $message): SentMessage;

    /**
     * Submit a template to Meta for review.
     *
     * @throws WhatsAppException
     */
    public function submitTemplate(TemplateDefinition $template): TemplateStatus;

    /**
     * Fetch the current status of a submitted template.
     *
     * @throws WhatsAppException
     */
    public function templateStatus(string $templateId): TemplateStatus;

    /**
     * Read the configured number and WhatsApp Business account, without sending anything.
     *
     * @throws WhatsAppException
     */
    public function checkConnection(): ConnectionCheck;
}
