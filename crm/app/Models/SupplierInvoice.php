<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Facture reçue d'un fournisseur : montants saisis par taux de TVA, pièce jointe, règlements et retenue à la source. */
class SupplierInvoice extends Model
{
    use Auditable;

    public const STATUSES = ['draft', 'to_pay', 'partial', 'paid'];

    protected $fillable = [
        'status', 'supplier_id', 'purchase_order_id', 'project_id', 'recurring_cost_id', 'reference', 'label', 'category', 'issue_date',
        'due_date', 'currency', 'tax_breakdown', 'net_total', 'tax_total', 'stamp_amount', 'total', 'paid_total', 'withholding_total',
        'file_path', 'file_name', 'notes', 'paid_at', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date', 'due_date' => 'date', 'paid_at' => 'datetime', 'tax_breakdown' => 'array',
            'net_total' => 'decimal:3', 'tax_total' => 'decimal:3', 'stamp_amount' => 'decimal:3', 'total' => 'decimal:3',
            'paid_total' => 'decimal:3', 'withholding_total' => 'decimal:3',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function recurringCost(): BelongsTo
    {
        return $this->belongsTo(RecurringCost::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SupplierPayment::class)->orderBy('paid_on');
    }

    public function balance(): float
    {
        return $this->status === 'draft' ? 0.0 : round((float) $this->total - (float) $this->paid_total - (float) $this->withholding_total, 3);
    }

    public function isOverdue(): bool
    {
        return in_array($this->status, ['to_pay', 'partial'], true) && $this->due_date !== null && $this->due_date->lt(today()) && $this->balance() > 0;
    }

    public function displayStatus(): string
    {
        return $this->isOverdue() ? 'overdue' : $this->status;
    }
}
