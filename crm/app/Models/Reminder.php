<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Relance d'une facture en retard : préparée par le planificateur, envoyée par e-mail ou marquée comme faite. */
class Reminder extends Model
{
    public const STATUSES = ['pending', 'sent', 'skipped'];

    protected $fillable = ['invoice_id', 'level', 'due_on', 'status', 'channel', 'recipient', 'sent_at', 'sent_by'];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'sent_at' => 'datetime', 'level' => 'integer'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sent_by');
    }

    /** Adresse du destinataire : contact de la facture, sinon e-mail de la société. */
    public function recipientEmail(): ?string
    {
        $invoice = $this->invoice;
        return $invoice->contact?->email ?: ($invoice->company?->email ?: null);
    }
}
