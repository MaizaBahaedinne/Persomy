<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Devis. Cycle : brouillon → (en attente de validation si HT > seuil) → envoyé → accepté / refusé / expiré.
 * Une modification après envoi crée une nouvelle version (même numéro, version + 1) ; l'ancienne devient « remplacée ».
 */
class Quote extends Model
{
    use Auditable;

    public const STATUSES = ['draft', 'pending', 'sent', 'accepted', 'refused', 'expired', 'superseded'];

    protected $fillable = [
        'number', 'version', 'previous_id', 'status', 'company_id', 'contact_id', 'lead_id', 'title', 'locale', 'currency',
        'issue_date', 'valid_until', 'discount_percent', 'subtotal', 'discount_total', 'net_total', 'tax_total', 'total',
        'tax_breakdown', 'notes', 'terms', 'internal_notes', 'created_by', 'approved_by', 'approved_at', 'approval_comment',
        'sent_at', 'decided_at', 'decided_by', 'decided_ip', 'decision_comment',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date', 'valid_until' => 'date', 'discount_percent' => 'decimal:2',
            'subtotal' => 'decimal:3', 'discount_total' => 'decimal:3', 'net_total' => 'decimal:3', 'tax_total' => 'decimal:3', 'total' => 'decimal:3',
            'tax_breakdown' => 'array', 'approved_at' => 'datetime', 'sent_at' => 'datetime', 'decided_at' => 'datetime',
            'version' => 'integer',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(QuoteLine::class)->orderBy('position');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function previous(): BelongsTo
    {
        return $this->belongsTo(Quote::class, 'previous_id');
    }

    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    /** Référence affichée : numéro et version, ou « brouillon n° id ». */
    public function reference(): string
    {
        if ($this->number === null) {
            return __('crm.quotes.draft_ref', ['id' => $this->id]);
        }
        return $this->version > 1 ? $this->number . ' v' . $this->version : $this->number;
    }

    /** Marge (HT après remise globale − coûts), si les coûts sont connus. */
    public function margin(): ?float
    {
        $lines = $this->lines->where('kind', 'item');
        if ($lines->isEmpty() || $lines->contains(fn (QuoteLine $l) => $l->unit_cost === null)) {
            return null;
        }
        $cost = $lines->sum(fn (QuoteLine $l) => (float) $l->unit_cost * (float) $l->quantity);
        return (float) $this->net_total - $cost;
    }
}
