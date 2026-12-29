<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Encaissement sur une facture : montant reçu + retenue à la source éventuelle (les deux soldent la facture). */
class Payment extends Model
{
    use Auditable;

    public const METHODS = ['transfer', 'cheque', 'cash', 'card', 'paypal', 'other'];

    protected $fillable = ['invoice_id', 'paid_on', 'method', 'amount', 'withholding_amount', 'withholding_ref', 'reference', 'notes', 'created_by'];

    protected function casts(): array
    {
        return ['paid_on' => 'date', 'amount' => 'decimal:3', 'withholding_amount' => 'decimal:3'];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
