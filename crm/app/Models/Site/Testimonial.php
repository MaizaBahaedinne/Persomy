<?php

namespace App\Models\Site;

use Illuminate\Database\Eloquent\Model;

/**
 * Avis client (table testimonials du site), déposé depuis l'espace client sur un projet terminé.
 * Affiché sur le site seulement après relecture et publication dans le CRM (Site web > Avis clients).
 * Le texte du client n'est jamais modifié : seuls l'affichage (nom, fonction, société, ordre) et la publication le sont.
 */
class Testimonial extends Model
{
    protected $connection = 'site';
    protected $table = 'testimonials';
    protected $fillable = [
        'project_id', 'crm_project_id', 'crm_company_id', 'author_name', 'author_role', 'company_name', 'rating', 'body', 'locale',
        'is_published', 'published_at', 'sort_order', 'consent_at',
    ];

    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'published_at' => 'datetime', 'consent_at' => 'datetime', 'rating' => 'integer'];
    }

    public function crmProject(): ?\App\Models\Project
    {
        return $this->crm_project_id ? \App\Models\Project::query()->find($this->crm_project_id) : null;
    }
}
