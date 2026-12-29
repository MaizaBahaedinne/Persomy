<?php

use App\Services\LeadImporter;
use App\Services\QuoteService;
use Illuminate\Support\Facades\Schedule;

// Demandes du formulaire du site → prospects (cron : * * * * * php artisan schedule:run).
Schedule::call(fn () => app(LeadImporter::class)->import())->everyFiveMinutes()->name('crm:import-leads')->withoutOverlapping();

// Devis envoyés dont la validité est dépassée → « expiré ».
Schedule::call(fn () => app(QuoteService::class)->expireOutdated())->dailyAt('00:10')->name('crm:expire-quotes');
