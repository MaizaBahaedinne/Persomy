<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Currency extends Model
{
    use Auditable;

    protected $primaryKey = 'code';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['code', 'name', 'symbol', 'decimals', 'is_active'];

    protected function casts(): array
    {
        return ['decimals' => 'integer', 'is_active' => 'boolean'];
    }

    /** Arrondi au nombre de décimales de la devise (TND : 3, EUR : 2). */
    public function round(float|string $amount): string
    {
        return number_format(round((float) $amount, $this->decimals), $this->decimals, '.', '');
    }
}
