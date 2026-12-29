<?php

namespace App\Console\Commands;

use App\Support\SiteSchema;
use Illuminate\Console\Command;

/** Développement local sans la base du site : crée une copie minimale de ses tables (jamais en production). */
class DevSiteTables extends Command
{
    protected $signature = 'crm:dev-site-tables';
    protected $description = 'Crée localement les tables du site utilisées par le CRM (développement uniquement)';

    public function handle(): int
    {
        if (app()->isProduction()) {
            $this->error('Refusé en production : les tables du site existent déjà.');
            return self::FAILURE;
        }
        SiteSchema::create();
        $this->info('Tables du site créées (admins, site_settings, contact_submissions, projects).');
        return self::SUCCESS;
    }
}
