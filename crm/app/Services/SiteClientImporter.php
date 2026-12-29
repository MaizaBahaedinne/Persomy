<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Company;
use Illuminate\Support\Facades\DB;

/**
 * Crée une fiche société pour chaque client cité dans les projets du site (projects.client_name),
 * avec son logo. Les clients déjà présents (même nom) sont ignorés : l'opération peut être relancée.
 */
class SiteClientImporter
{
    /** @return int nombre de sociétés créées */
    public function import(): int
    {
        $rows = DB::connection('site')->table('projects')
            ->whereNotNull('client_name')->where('client_name', '<>', '')
            ->orderBy('id')->get(['client_name', 'client_logo', 'website_url']);
        $created = 0;
        foreach ($rows->groupBy(fn ($r) => mb_strtolower(trim($r->client_name))) as $group) {
            $name = trim($group->first()->client_name);
            $exists = Company::query()
                ->where(fn ($q) => $q->where('site_client_name', $name)->orWhereRaw('LOWER(name) = ?', [mb_strtolower($name)]))
                ->exists();
            if ($exists) {
                continue;
            }
            Company::query()->create([
                'name' => $name,
                'status' => 'client',
                'site_client_name' => $name,
                'site_logo' => $group->pluck('client_logo')->filter()->first(),
                'website' => $group->pluck('website_url')->filter()->first(),
                'source' => 'site_projects',
            ]);
            $created++;
        }
        if ($created > 0) {
            AuditLog::record('companies.imported_from_site', null, [], ['count' => $created]);
        }
        return $created;
    }
}
