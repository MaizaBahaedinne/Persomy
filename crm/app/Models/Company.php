<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** Société (client, prospect ou ancien client). Les données légales servent aux devis et factures. */
class Company extends Model
{
    use Auditable;

    public const TYPES = ['company', 'individual', 'foreign'];
    public const STATUSES = ['prospect', 'client', 'inactive'];

    protected $fillable = [
        'name', 'type', 'status', 'tax_id', 'email', 'phone', 'website', 'address', 'city', 'postal_code',
        'country', 'locale', 'currency', 'payment_terms_days', 'withholding_tax', 'site_client_name', 'site_logo',
        'source', 'notes', 'owner_id',
    ];

    protected function casts(): array
    {
        return ['withholding_tax' => 'boolean', 'payment_terms_days' => 'integer'];
    }

    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class)->orderByDesc('is_primary')->orderBy('last_name');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class)->latest();
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'related')->latest('happened_at');
    }

    /** Logo repris du site vitrine (projets), s'il existe. */
    public function logoUrl(): ?string
    {
        return $this->site_logo ? config('app.site_url') . '/uploads/clients/' . rawurlencode($this->site_logo) : null;
    }
}
