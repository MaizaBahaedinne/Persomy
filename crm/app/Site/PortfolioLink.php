<?php

namespace App\Site;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Project;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\SiteClientImporter;
use Illuminate\Support\Str;

/**
 * Réalisations du site ↔ projets du CRM.
 * - import : chaque réalisation (hors démonstration) devient un projet « terminé », rattaché à son client ;
 * - publication : un projet du CRM crée sa réalisation en brouillon sur le site, à compléter avant mise en ligne.
 */
final class PortfolioLink
{
    public function __construct(private ProjectService $projects, private SiteClientImporter $clients) {}

    /**
     * Les clients cités sont d'abord créés comme sociétés (s'ils n'existent pas) ; une réalisation sans client
     * n'est pas importée (un projet du CRM appartient toujours à un client).
     *
     * @return array{created:int,skipped:int}
     */
    public function importAll(User $by): array
    {
        $this->clients->import();
        $skipped = 0;
        $def = ContentTypes::get('realisations');
        $linked = Project::query()->whereNotNull('site_project_id')->pluck('site_project_id')->map(fn ($id) => (int) $id)->all();
        $created = 0;
        foreach (ContentRepository::list($def) as $row) {
            if ((bool) $row->is_demo || in_array((int) $row->id, $linked, true)) {
                continue;
            }
            $company = $this->companyFor($row->client_name);
            if ($company === null) {
                $skipped++;
                continue;
            }
            $done = $row->published_at ?? $row->created_at;
            $project = $this->projects->create([
                'name' => mb_substr($row->label, 0, 150),
                'company_id' => $company->id,
                'site_project_id' => (int) $row->id,
                'status' => 'completed',
                'completed_at' => $done,
                'due_date' => $done ? substr((string) $done, 0, 10) : null,
                'currency' => \App\Models\Setting::get('company.currency', 'TND'),
                'description' => self::summary($row) ?: null,
                'client_visible' => false,
            ], $by);
            AuditLog::record('projects.imported_from_site', $project, [], ['site_project' => $row->id]);
            $created++;
        }
        return ['created' => $created, 'skipped' => $skipped];
    }

    /** Crée la réalisation (brouillon) d'un projet et les relie. @return int id de la réalisation */
    public function publish(Project $project): int
    {
        if ($project->site_project_id !== null && ContentRepository::db()->table('projects')->where('id', $project->site_project_id)->exists()) {
            return (int) $project->site_project_id;
        }
        $base = Str::slug($project->name) ?: 'projet';
        $base = mb_substr($base, 0, 110);
        $slug = $base;
        for ($i = 2; ContentRepository::db()->table('projects')->where('slug', $slug)->exists(); $i++) {
            $slug = $base . '-' . $i;
        }
        $now = now()->format('Y-m-d H:i:s');
        $id = ContentRepository::transaction(function () use ($project, $slug, $now): int {
            $id = (int) ContentRepository::db()->table('projects')->insertGetId([
                'slug' => $slug, 'status' => 'draft', 'is_demo' => 0, 'client_name' => $project->company->name,
                'created_at' => $now, 'updated_at' => $now,
            ]);
            ContentRepository::db()->table('project_translations')->insert(['project_id' => $id, 'locale' => 'fr', 'title' => mb_substr($project->name, 0, 200)]);
            return $id;
        });
        $project->forceFill(['site_project_id' => $id])->save();
        AuditLog::record('projects.published_to_site', $project, [], ['site_project' => $id]);
        return $id;
    }

    private function companyFor(?string $client): ?Company
    {
        $client = trim((string) $client);
        if ($client === '') {
            return null;
        }
        return Company::query()->where('site_client_name', $client)->first()
            ?? Company::query()->whereRaw('LOWER(name) = ?', [mb_strtolower($client)])->first();
    }

    private static function summary(object $row): string
    {
        foreach (['fr', 'en', 'ar'] as $locale) {
            $s = trim((string) ($row->tr[$locale]['summary'] ?? ''));
            if ($s !== '') {
                return $s;
            }
        }
        return '';
    }
}
