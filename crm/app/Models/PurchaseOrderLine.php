<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['position', 'kind', 'product_id', 'description', 'quantity', 'unit', 'unit_price', 'discount_percent', 'tax_rate_id', 'tax_rate', 'line_total', 'unit_cost'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:3', 'unit_price' => 'decimal:3', 'discount_percent' => 'decimal:2', 'tax_rate' => 'decimal:3', 'line_total' => 'decimal:3', 'unit_cost' => 'decimal:3'];
    }

    public function isSection(): bool
    {
        return $this->kind === 'section';
    }
}
