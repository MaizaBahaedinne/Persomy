<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Fournisseur (prestataire, éditeur, hébergeur, sous-traitant…), distinct des sociétés clientes. */
class Supplier extends Model
{
    use Auditable;

    /** Catégories de dépense (aussi utilisées sur les factures et les coûts récurrents). */
    public const CATEGORIES = ['hosting', 'software', 'subcontracting', 'hardware', 'marketing', 'office', 'travel', 'services', 'other'];

    protected $fillable = [
        'name', 'category', 'tax_id', 'contact_name', 'email', 'phone', 'website', 'address', 'city', 'country', 'currency',
        'payment_terms_days', 'bank_name', 'rib', 'iban', 'withholding_tax', 'notes', 'is_active',
    ];

    protected function casts(): array
    {
        return ['withholding_tax' => 'boolean', 'is_active' => 'boolean', 'payment_terms_days' => 'integer'];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class)->orderByDesc('id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class)->orderByDesc('issue_date');
    }

    public function recurringCosts(): HasMany
    {
        return $this->hasMany(RecurringCost::class);
    }
}
