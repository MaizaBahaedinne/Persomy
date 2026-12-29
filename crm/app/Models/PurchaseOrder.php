<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bon de commande : brouillon → (en attente de validation au-delà du seuil) → validé → envoyé → reçu ; ou annulé.
 * Le numéro BC-AAAA-NNNN est attribué à la validation.
 */
class PurchaseOrder extends Model
{
    use Auditable;

    public const STATUSES = ['draft', 'pending', 'approved', 'sent', 'received', 'cancelled'];

    protected $fillable = [
        'number', 'status', 'supplier_id', 'project_id', 'title', 'locale', 'currency', 'issue_date', 'expected_on', 'discount_percent',
        'subtotal', 'discount_total', 'net_total', 'tax_total', 'total', 'tax_breakdown', 'notes', 'terms', 'internal_notes',
        'created_by', 'approved_by', 'approved_at', 'approval_comment', 'sent_at', 'received_at',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date', 'expected_on' => 'date', 'approved_at' => 'datetime', 'sent_at' => 'datetime', 'received_at' => 'datetime',
            'discount_percent' => 'decimal:2', 'subtotal' => 'decimal:3', 'discount_total' => 'decimal:3', 'net_total' => 'decimal:3',
            'tax_total' => 'decimal:3', 'total' => 'decimal:3', 'tax_breakdown' => 'array',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class)->orderBy('position');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function reference(): string
    {
        return $this->number ?? __('crm.purchases.draft_ref', ['id' => $this->id]);
    }
}
