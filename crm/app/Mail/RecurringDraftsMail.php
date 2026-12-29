<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Avis à la Finance : brouillons de factures périodiques créés, à vérifier puis émettre. */
class RecurringDraftsMail extends Mailable
{
    /** @param list<\App\Models\Invoice> $invoices */
    public function __construct(public array $invoices)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: trans_choice('crm.recurring.mail_subject', count($this->invoices), ['n' => count($this->invoices)]));
    }

    public function content(): Content
    {
        return new Content(text: 'mail.recurring-drafts', with: ['invoices' => $this->invoices]);
    }
}
