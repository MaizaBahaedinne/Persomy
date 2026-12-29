<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Facture, facture d'acompte ou avoir.
 * Brouillon modifiable → émise (numéro, montants et PDF figés) → partiellement payée / payée, ou soldée par avoir.
 */
class Invoice extends Model
{
    use Auditable;

    public const TYPES = ['invoice', 'deposit', 'credit_note'];
    public const STATUSES = ['draft', 'issued', 'partial', 'paid', 'credited'];

    protected $fillable = [
        'type', 'number', 'status', 'company_id', 'contact_id', 'quote_id', 'invoice_id', 'recurring_invoice_id', 'title', 'locale', 'currency',
        'issue_date', 'due_date', 'discount_percent', 'subtotal', 'discount_total', 'deposit_total', 'net_total', 'tax_total',
        'total', 'stamp_amount', 'grand_total', 'tax_breakdown', 'deductions', 'paid_total', 'withholding_total', 'credited_total',
        'notes', 'terms', 'internal_notes', 'created_by', 'issued_at', 'issued_by', 'pdf_path', 'pdf_sha256', 'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date', 'due_date' => 'date', 'issued_at' => 'datetime', 'paid_at' => 'datetime',
            'discount_percent' => 'decimal:2', 'subtotal' => 'decimal:3', 'discount_total' => 'decimal:3', 'deposit_total' => 'decimal:3',
            'net_total' => 'decimal:3', 'tax_total' => 'decimal:3', 'total' => 'decimal:3', 'stamp_amount' => 'decimal:3',
            'grand_total' => 'decimal:3', 'paid_total' => 'decimal:3', 'withholding_total' => 'decimal:3', 'credited_total' => 'decimal:3',
            'tax_breakdown' => 'array', 'deductions' => 'array',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('position');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on');
    }

    public function creditNotes(): HasMany
    {
        return $this->hasMany(Invoice::class, 'invoice_id')->where('type', 'credit_note');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(Invoice::class, 'quote_id', 'quote_id')->where('type', 'deposit');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(Quote::class);
    }

    public function original(): BelongsTo
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function recurring(): BelongsTo
    {
        return $this->belongsTo(RecurringInvoice::class, 'recurring_invoice_id');
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(Reminder::class)->orderBy('level');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function isCreditNote(): bool
    {
        return $this->type === 'credit_note';
    }

    public function reference(): string
    {
        return $this->number ?? __('crm.invoices.draft_ref', ['id' => $this->id]);
    }

    /** Reste à encaisser (négatif : trop-perçu à rembourser). */
    public function balance(): float
    {
        if ($this->isCreditNote() || $this->isDraft()) {
            return 0.0;
        }
        return round((float) $this->grand_total - (float) $this->paid_total - (float) $this->withholding_total - (float) $this->credited_total, 3);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['issued', 'partial'], true) && $this->due_date !== null && $this->due_date->lt(today()) && $this->balance() > 0;
    }

    /** Statut à afficher (« en retard » calculé, non stocké). */
    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }
}
