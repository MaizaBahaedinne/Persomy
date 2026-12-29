<?php

namespace App\Console\Commands;

use App\Services\CatalogPricingImporter;
use Illuminate\Console\Command;
use InvalidArgumentException;

/** Grille de prix → sous-services du site (masqués) et articles du catalogue. Simulation sans --apply. */
class ImportPricing extends Command
{
    protected $signature = 'crm:import-pricing {file : fichier texte, colonnes séparées par des tabulations ou des points-virgules} {--apply : enregistre (sinon simulation)}';
    protected $description = 'Importe une grille de prix : sous-services du site et articles du catalogue';

    public function handle(CatalogPricingImporter $importer): int
    {
        $file = (string) $this->argument('file');
        if (!is_file($file) || !is_readable($file)) {
            $this->error("Fichier introuvable : $file");
            return self::FAILURE;
        }
        try {
            foreach ($importer->run((string) file_get_contents($file), (bool) $this->option('apply')) as $line) {
                $this->line($line);
            }
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
