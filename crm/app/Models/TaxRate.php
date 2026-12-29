<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class TaxRate extends Model
{
    use Auditable;

    protected $fillable = ['name', 'rate', 'legal_mention', 'is_default', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['rate' => 'decimal:3', 'is_default' => 'boolean', 'is_active' => 'boolean', 'sort_order' => 'integer'];
    }
}
