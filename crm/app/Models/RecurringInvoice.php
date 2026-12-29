<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Concerns\Recurs;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modèle de facture périodique : à chaque échéance, le planificateur crée une facture brouillon
 * (jamais émise ni envoyée automatiquement).
 */
class RecurringInvoice extends Model
{
    use Auditable, Recurs;

    protected $fillable = [
        'company_id', 'contact_id', 'title', 'locale', 'currency', 'discount_percent', 'lines', 'notes', 'terms', 'internal_notes',
        'interval_count', 'interval_unit', 'start_date', 'next_date', 'end_date', 'max_occurrences', 'occurrences', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'lines' => 'array', 'start_date' => 'date', 'next_date' => 'date', 'end_date' => 'date',
            'discount_percent' => 'decimal:2', 'is_active' => 'boolean', 'interval_count' => 'integer',
            'max_occurrences' => 'integer', 'occurrences' => 'integer',
        ];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class)->orderByDesc('id');
    }
}
