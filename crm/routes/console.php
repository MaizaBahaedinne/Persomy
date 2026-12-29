<?php

use App\Services\LeadImporter;
use Illuminate\Support\Facades\Schedule;

// Demandes du formulaire du site → prospects (cron : * * * * * php artisan schedule:run).
Schedule::call(fn () => app(LeadImporter::class)->import())->everyFiveMinutes()->name('crm:import-leads')->withoutOverlapping();
