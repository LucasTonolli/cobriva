<?php

namespace App\Http\Controllers;

use App\Enums\ChargeChannel;
use App\Enums\ChargeSendStatus;
use App\Enums\ChargeStatus;
use App\Enums\PixKeyType;
use App\Http\Requests\Charges\ChargeRequest;
use App\Jobs\SendCharge;
use App\Models\Charge;
use App\Models\Contact;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ChargeController extends Controller
{
    /**
     * List the charges, optionally filtered by financial status (?status=) and send status (?send_status=).
     */
    public function index(Request $request): Response
    {
        $status = ChargeStatus::tryFrom($request->string('status')->value());
        $sendStatus = ChargeSendStatus::tryFrom($request->string('send_status')->value());

        $charges = Charge::query()
            ->with(['contact', 'latestDispatch'])
            ->when($status, fn ($query, ChargeStatus $status) => $query->ofStatus($status))
            ->when($sendStatus, fn ($query, ChargeSendStatus $sendStatus) => $query->ofSendStatus($sendStatus))
            ->orderByDesc('scheduled_for')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Charge $charge): array => $this->present($charge));

        return Inertia::render('charges/Index', [
            'charges' => $charges,
            'filters' => [
                'status' => $status?->value,
                'send_status' => $sendStatus?->value,
            ],
            'statusOptions' => ChargeStatus::options(),
            'sendStatusOptions' => ChargeSendStatus::options(),
        ]);
    }

    /**
     * Show the form to create a charge.
     */
    public function create(): Response
    {
        return Inertia::render('charges/Form', [
            'charge' => null,
            ...$this->formOptions(),
        ]);
    }

    /**
     * Create a pending charge, with its schedule, txid and Pix payload.
     */
    public function store(ChargeRequest $request): RedirectResponse
    {
        $charge = new Charge($request->chargeAttributes());
        $charge->schedule();
        $charge->refreshPix(Setting::current());
        $charge->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Charge created.')]);

        return to_route('charges.show', $charge);
    }

    /**
     * Show a charge with its Pix code.
     */
    public function show(Charge $charge): Response
    {
        $charge->load(['contact', 'latestDispatch']);

        return Inertia::render('charges/Show', [
            'charge' => [
                ...$this->present($charge),
                'pix_payload' => $charge->pix_payload,
                'txid' => $charge->txid,
                'send_error' => $charge->latestDispatch?->isFailed() ? $charge->latestDispatch->error_message : null,
            ],
        ]);
    }

    /**
     * Show the form to edit a charge, while it is still editable (RN06).
     */
    public function edit(Charge $charge): Response|RedirectResponse
    {
        if (! $charge->isEditable()) {
            return $this->refuse($charge, __('This charge can no longer be edited.'));
        }

        $charge->load(['contact', 'latestDispatch']);

        return Inertia::render('charges/Form', [
            'charge' => $this->present($charge),
            ...$this->formOptions(),
        ]);
    }

    /**
     * Update a charge while it is still editable (RN06), recalculating the schedule and the Pix payload.
     */
    public function update(ChargeRequest $request, Charge $charge): RedirectResponse
    {
        if (! $charge->isEditable()) {
            return $this->refuse($charge, __('This charge can no longer be edited.'));
        }

        $charge->fill($request->chargeAttributes());
        $charge->schedule();
        $charge->refreshPix(Setting::current());
        $charge->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Charge updated.')]);

        return to_route('charges.show', $charge);
    }

    /**
     * Mark a pending charge as paid.
     */
    public function pay(Charge $charge): RedirectResponse
    {
        if (! $charge->isPending()) {
            return $this->refuse($charge, __('Only pending charges can be marked as paid.'));
        }

        $charge->markAsPaid();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Charge marked as paid.')]);

        return back();
    }

    /**
     * Cancel a pending charge (RN07).
     */
    public function cancel(Charge $charge): RedirectResponse
    {
        if (! $charge->isPending()) {
            return $this->refuse($charge, __('Only pending charges can be canceled.'));
        }

        $charge->cancel();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Charge canceled.')]);

        return back();
    }

    /**
     * Send again a pending charge whose latest attempt failed (RN08), as a new attempt.
     */
    public function resend(Charge $charge): RedirectResponse
    {
        if (! $charge->canBeResent()) {
            return $this->refuse($charge, __('Only pending charges whose send failed can be sent again.'));
        }

        SendCharge::dispatch($charge, $charge->latestDispatch?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Resend requested.')]);

        return back();
    }

    /**
     * Send a scheduled charge now, moving its send date and slot to this moment (RN22).
     */
    public function sendNow(Charge $charge): RedirectResponse
    {
        if (! $charge->canBeSentNow()) {
            return $this->refuse($charge, __('Only scheduled charges that were not sent yet can be sent now.'));
        }

        $charge->rescheduleToNow();

        SendCharge::dispatch($charge);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Send requested.')]);

        return back();
    }

    /**
     * Go back to the charge with an error toast.
     */
    private function refuse(Charge $charge, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'error', 'message' => $message]);

        return to_route('charges.show', $charge);
    }

    /**
     * Get the options of the charge form.
     *
     * The default key is reported apart from the receiver, because a charge with
     * a specific key needs only the receiver name and city (RN20).
     *
     * Contacts report whether they have an e-mail, which the e-mail channel needs (RN16).
     *
     * @return array{contacts: list<array{id: int, name: string, has_email: bool}>, channels: list<array{value: string, label: string}>, sendSlots: list<string>, isReceiverConfigured: bool, hasDefaultPixKey: bool, pixKeyTypes: list<array{value: string, label: string}>}
     */
    private function formOptions(): array
    {
        $settings = Setting::current();

        return [
            'contacts' => array_values(Contact::query()
                ->orderBy('name')
                ->orderBy('id')
                ->get(['id', 'name', 'email'])
                ->map(fn (Contact $contact): array => [
                    'id' => $contact->id,
                    'name' => $contact->name,
                    'has_email' => filled($contact->email),
                ])
                ->all()),
            'channels' => ChargeChannel::options(),
            'sendSlots' => $settings->send_slots,
            'isReceiverConfigured' => filled($settings->pix_receiver_name) && filled($settings->pix_receiver_city),
            'hasDefaultPixKey' => filled($settings->pix_key),
            'pixKeyTypes' => PixKeyType::options(),
        ];
    }

    /**
     * Serialize a charge for the pages. The contact's phone and e-mail are not needed.
     *
     * @return array<string, mixed>
     */
    private function present(Charge $charge): array
    {
        $status = $charge->status();
        $sendStatus = $charge->sendStatus();

        return [
            'id' => $charge->id,
            'contact' => [
                'id' => $charge->contact->id,
                'name' => $charge->contact->name,
                'is_deleted' => $charge->contact->trashed(),
            ],
            'channel' => ['value' => $charge->channel->value, 'label' => $charge->channel->label()],
            'amount_cents' => $charge->amount_cents,
            'description' => $charge->description,
            'due_date' => $charge->due_date->toDateString(),
            'send_date' => $charge->send_date->toDateString(),
            'send_slot' => $charge->send_slot,
            'scheduled_for' => $charge->scheduled_for->toIso8601String(),
            'status' => ['value' => $status->value, 'label' => $status->label()],
            'send_status' => $sendStatus ? ['value' => $sendStatus->value, 'label' => $sendStatus->label()] : null,
            'paid_at' => $charge->paid_at?->toIso8601String(),
            'canceled_at' => $charge->canceled_at?->toIso8601String(),
            'pix_key' => $charge->pix_key_type !== null && $charge->pix_key !== null ? [
                'type' => $charge->pix_key_type->value,
                'type_label' => $charge->pix_key_type->label(),
                'key' => $charge->pix_key,
            ] : null,
            'public_url' => route('public-charges.show', $charge->public_token),
            'can_edit' => $charge->isEditable(),
            'can_pay' => $charge->isPending(),
            'can_cancel' => $charge->isPending(),
            'can_resend' => $charge->canBeResent(),
            'can_send_now' => $charge->canBeSentNow(),
        ];
    }
}
