<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Installation et mises à jour : idempotent, ne crée aucun utilisateur (voir « php artisan crm:grant-access »). */
    public function run(): void
    {
        $this->call([RolesSeeder::class, DefaultsSeeder::class, PipelineSeeder::class]);
    }
}
