<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SupplierPayment extends Model
{
    public const METHODS = ['transfer', 'cheque', 'cash', 'card', 'paypal', 'other'];

    protected $fillable = ['supplier_invoice_id', 'paid_on', 'method', 'amount', 'withholding_amount', 'withholding_ref', 'reference', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount' => 'decimal:3', 'withholding_amount' => 'decimal:3'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(SupplierInvoice::class, 'supplier_invoice_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
