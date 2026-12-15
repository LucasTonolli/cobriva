<?php

namespace App\Http\Controllers;

use App\Http\Requests\Templates\MessageTemplateRequest;
use App\Models\MessageTemplate;
use App\Support\TemplateBody;
use App\Support\WhatsApp\WhatsAppException;
use App\Support\WhatsApp\WhatsAppGateway;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MessageTemplateController extends Controller
{
    /**
     * List the template versions, the newest first.
     */
    public function index(): Response
    {
        $templates = MessageTemplate::query()
            ->orderByDesc('version')
            ->get()
            ->map(fn (MessageTemplate $template): array => $this->present($template));

        return Inertia::render('templates/Index', [
            'templates' => $templates,
            'variables' => array_keys(TemplateBody::VARIABLES),
            'maxLength' => TemplateBody::MAX_LENGTH,
            'buttonText' => MessageTemplate::BUTTON_TEXT,
        ]);
    }

    /**
     * Create a draft with the next version: a new template, or a change to a
     * submitted one, which is never edited (RN13).
     */
    public function store(MessageTemplateRequest $request): RedirectResponse
    {
        MessageTemplate::newDraft($request->string('body')->value())->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft created.')]);

        return to_route('templates.index');
    }

    /**
     * Change the body of a draft. Submitted templates are not edited (RN13).
     */
    public function update(MessageTemplateRequest $request, MessageTemplate $template): RedirectResponse
    {
        if (! $template->isEditable()) {
            return $this->refuse(__('Only drafts can be edited. Create a new version instead.'));
        }

        $template->update(['body' => $request->string('body')->value()]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Draft updated.')]);

        return to_route('templates.index');
    }

    /**
     * Submit a draft to Meta for review.
     */
    public function submit(MessageTemplate $template, WhatsAppGateway $gateway): RedirectResponse
    {
        if (! $template->canBeSubmitted()) {
            return $this->refuse(__('Only drafts can be submitted.'));
        }

        try {
            $template->submit($gateway);
        } catch (WhatsAppException) {
            return $this->refuse(__('Could not submit the template. Try again later.'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template submitted for review.')]);

        return to_route('templates.index');
    }

    /**
     * Fetch the template status from Meta.
     */
    public function refreshStatus(MessageTemplate $template, WhatsAppGateway $gateway): RedirectResponse
    {
        if (! $template->isSubmitted()) {
            return $this->refuse(__('The template has not been submitted yet.'));
        }

        try {
            $template->refreshStatus($gateway);
        } catch (WhatsAppException) {
            return $this->refuse(__('Could not fetch the template status. Try again later.'));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Status updated: :status.', ['status' => $template->status->label()])]);

        return to_route('templates.index');
    }

    /**
     * Make an approved template the active one (RN12).
     */
    public function activate(MessageTemplate $template): RedirectResponse
    {
        if (! $template->canBeActivated()) {
            return $this->refuse(__('Only approved templates can be activated.'));
        }

        $template->activate();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Template activated.')]);

        return to_route('templates.index');
    }

    /**
     * Go back to the list with an error toast.
     */
    private function refuse(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return to_route('templates.index');
    }

    /**
     * Serialize a template for the page.
     *
     * @return array<string, mixed>
     */
    private function present(MessageTemplate $template): array
    {
        return [
            'id' => $template->id,
            'name' => $template->name,
            'version' => $template->version,
            'body' => $template->body,
            'status' => ['value' => $template->status->value, 'label' => $template->status->label()],
            'meta_category' => $template->meta_category,
            'has_changed_category' => $template->hasChangedCategory(),
            'rejection_reason' => $template->rejection_reason,
            'is_active' => $template->is_active,
            'submitted_at' => $template->submitted_at?->toIso8601String(),
            'approved_at' => $template->approved_at?->toIso8601String(),
            'can_edit' => $template->isEditable(),
            'can_submit' => $template->canBeSubmitted(),
            'can_refresh' => $template->isSubmitted(),
            'can_activate' => $template->canBeActivated(),
        ];
    }
}
