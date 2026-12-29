<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\Recurs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Coût récurrent (hébergement, licence, abonnement) : chaque échéance crée une facture fournisseur « à vérifier ». */
class RecurringCost extends Model
{
    use Auditable, Recurs;

    protected $fillable = [
        'supplier_id', 'project_id', 'label', 'category', 'currency', 'net_amount', 'tax_rate', 'interval_count', 'interval_unit',
        'start_date', 'next_date', 'end_date', 'max_occurrences', 'occurrences', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date', 'next_date' => 'date', 'end_date' => 'date', 'net_amount' => 'decimal:3', 'tax_rate' => 'decimal:3',
            'is_active' => 'boolean', 'interval_count' => 'integer', 'max_occurrences' => 'integer', 'occurrences' => 'integer',
        ];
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
        return $this->hasMany(SupplierInvoice::class)->orderByDesc('issue_date');
    }

    /** Équivalent mensuel HT (pour comparer des périodicités différentes). */
    public function monthlyAmount(): float
    {
        $months = $this->interval_unit === 'day' ? $this->interval_count / 30.4375 : $this->interval_count;
        return $months > 0 ? round((float) $this->net_amount / $months, 3) : 0.0;
    }
}
