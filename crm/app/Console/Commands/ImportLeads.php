<?php

namespace App\Console\Commands;

use App\Services\LeadImporter;
use App\Services\SiteClientImporter;
use Illuminate\Console\Command;

/** Import manuel : demandes du site → prospects ; avec --clients, clients des projets du site → sociétés. */
class ImportLeads extends Command
{
    protected $signature = 'crm:import-site {--clients : importe aussi les clients cités dans les projets du site}';
    protected $description = 'Importe les demandes de contact du site (et, en option, les clients des projets)';

    public function handle(LeadImporter $leads, SiteClientImporter $clients): int
    {
        $this->info('Prospects créés : ' . $leads->import());
        if ($this->option('clients')) {
            $this->info('Sociétés créées : ' . $clients->import());
        }
        return self::SUCCESS;
    }
}
