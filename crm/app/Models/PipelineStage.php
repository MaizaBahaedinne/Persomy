<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Étape du pipeline commercial ; nom traduit dans les trois langues de l'interface. */
class PipelineStage extends Model
{
    protected $fillable = ['name_fr', 'name_en', 'name_ar', 'probability', 'kind', 'sort_order'];

    protected function casts(): array
    {
        return ['probability' => 'integer', 'sort_order' => 'integer'];
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'stage_id');
    }

    public function name(): string
    {
        $locale = app()->getLocale();
        return $this->{'name_' . (in_array($locale, ['fr', 'en', 'ar'], true) ? $locale : 'fr')};
    }

    public function isClosed(): bool
    {
        return $this->kind !== 'open';
    }

    public static function ordered()
    {
        return static::query()->orderBy('sort_order')->orderBy('id')->get();
    }

    public static function firstOpen(): self
    {
        return static::query()->where('kind', 'open')->orderBy('sort_order')->firstOrFail();
    }
}
