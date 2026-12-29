<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Contact extends Model
{
    use Auditable;

    protected $fillable = ['company_id', 'first_name', 'last_name', 'job_title', 'email', 'phone', 'locale', 'is_primary', 'notes'];

    protected function casts(): array
    {
        return ['is_primary' => 'boolean'];
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function clientAccount(): HasOne
    {
        return $this->hasOne(ClientAccount::class);
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'related')->latest('happened_at');
    }

    public function fullName(): string
    {
        return trim(($this->first_name ?? '') . ' ' . $this->last_name);
    }
}
