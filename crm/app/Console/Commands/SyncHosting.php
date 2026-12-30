<?php

namespace App\Console\Commands;

use App\Services\HostingSync;
use Illuminate\Console\Command;
use RuntimeException;

/** Relit la liste des sites exportée de CyberPanel et vérifie les certificats SSL. */
class SyncHosting extends Command
{
    protected $signature = 'crm:hosting-sync {--file= : autre fichier que HOSTING_SITES_FILE}';
    protected $description = 'Met à jour les sites hébergés et leurs certificats SSL';

    public function handle(HostingSync $sync): int
    {
        try {
            $c = $sync->import($this->option('file') ?: null);
        } catch (RuntimeException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info("Sites ajoutés : {$c['added']} · mis à jour : {$c['updated']} · disparus : {$c['missing']}");
        $this->info('Certificats vérifiés : ' . $sync->checkCertificates());
        return self::SUCCESS;
    }
}
