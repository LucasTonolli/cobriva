<?php

namespace App\Mail;

use App\Models\Charge;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail of a charge: a summary and the "Acessar cobrança" button to the
 * public page. The Pix code is only on the page (RN16, project §5.8).
 *
 * It is sent by the send job, not queued on its own.
 */
class ChargeMail extends Mailable
{
    public function __construct(public Charge $charge) {}

    /**
     * Get the message envelope, replying to the configured address.
     */
    public function envelope(): Envelope
    {
        $replyTo = config('mail.charge_reply_to.address');

        return new Envelope(
            subject: __('Charge: :description', ['description' => $this->charge->description]),
            replyTo: is_string($replyTo) && $replyTo !== ''
                ? [new Address($replyTo, config('mail.charge_reply_to.name'))]
                : [],
        );
    }

    /**
     * Get the message content definition, with the values formatted for the contact.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.charge',
            text: 'mail.charge-text',
            with: [
                ...$this->charge->messageVariables(),
                'url' => route('public-charges.show', $this->charge->public_token),
            ],
        );
    }
}
