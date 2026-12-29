<?php

namespace App\Mail;

use App\Models\Reminder;
use App\Models\Setting;
use Illuminate\Mail\Attachment;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Relance envoyée au client, dans la langue de la facture, avec la lettre et la facture en PDF. */
class ReminderMail extends Mailable
{
    public function __construct(public Reminder $reminder, private readonly string $letterPdf, private readonly string $invoicePdf)
    {
    }

    public function envelope(): Envelope
    {
        $invoice = $this->reminder->invoice;
        $replyTo = Setting::get('company.email');
        return new Envelope(
            subject: __('documents.reminder.subject', ['title' => __('documents.reminder.titles.' . min($this->reminder->level, 3)), 'number' => $invoice->number, 'company' => Setting::get('company.name', config('app.name'))]),
            replyTo: $replyTo ? [$replyTo] : [],
        );
    }

    public function content(): Content
    {
        return new Content(text: 'mail.reminder', with: ['reminder' => $this->reminder, 'invoice' => $this->reminder->invoice]);
    }

    /** @return list<Attachment> */
    public function attachments(): array
    {
        $number = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $this->reminder->invoice->number);
        return [
            Attachment::fromData(fn () => $this->letterPdf, 'relance-' . $number . '.pdf')->withMime('application/pdf'),
            Attachment::fromData(fn () => $this->invoicePdf, $number . '.pdf')->withMime('application/pdf'),
        ];
    }
}
