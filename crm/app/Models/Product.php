<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Models\Site\Service;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Article du catalogue. Un article rattaché à un service du site (site_service_id) en reprend le titre et le
 * résumé dans chaque langue : ils se modifient dans l'administration du site.
 */
class Product extends Model
{
    use Auditable;

    public const TYPES = ['service', 'product'];
    public const UNITS = ['unit', 'hour', 'day', 'month', 'year', 'flat'];

    protected $fillable = [
        'sku', 'type', 'site_service_id', 'name_fr', 'name_en', 'name_ar', 'description_fr', 'description_en', 'description_ar',
        'unit', 'price', 'purchase_price', 'market_min', 'market_max', 'price_basis', 'internal_notes', 'tax_rate_id', 'is_active',
    ];

    /** Base du prix de vente : votre prix actuel, prix relevé sur le marché, estimation (jours × taux). */
    public const PRICE_BASES = ['current', 'market', 'estimate'];

    protected function casts(): array
    {
        return ['price' => 'decimal:3', 'purchase_price' => 'decimal:3', 'market_min' => 'decimal:3', 'market_max' => 'decimal:3', 'is_active' => 'boolean', 'site_service_id' => 'integer'];
    }

    public function taxRate(): BelongsTo
    {
        return $this->belongsTo(TaxRate::class);
    }

    public function name(?string $locale = null): string
    {
        $locale = $this->locale($locale);
        // La désignation saisie dans l'article prime ; sinon le titre du service du site.
        if (($own = trim((string) $this->{'name_' . $locale})) !== '') {
            return $own;
        }
        if ($this->site_service_id && ($t = Service::translation($this->site_service_id, $locale)) && $t['title'] !== '') {
            // Sous-service : « Service – Sous-service », pour qu'une ligne de devis reste explicite.
            $parent = Service::rows()[$this->site_service_id]->parent_id ?? null;
            $pt = $parent ? (Service::translation($parent, $locale)['title'] ?? '') : '';
            return $pt !== '' ? $pt . ' – ' . $t['title'] : $t['title'];
        }
        return (string) ($this->{'name_' . $locale} ?: $this->name_fr ?: $this->name_en ?: $this->name_ar);
    }

    public function description(?string $locale = null): string
    {
        $locale = $this->locale($locale);
        if (($own = trim((string) $this->{'description_' . $locale})) !== '') {
            return $own;
        }
        if ($this->site_service_id && ($t = Service::translation($this->site_service_id, $locale))) {
            return $t['summary'];
        }
        return (string) ($this->{'description_' . $locale} ?: $this->description_fr);
    }

    private function locale(?string $locale): string
    {
        $locale ??= app()->getLocale();
        return in_array($locale, ['fr', 'en', 'ar'], true) ? $locale : 'fr';
    }
}
