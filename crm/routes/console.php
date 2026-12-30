<?php

use App\Services\LeadImporter;
use App\Services\QuoteService;
use App\Services\RecurringInvoiceService;
use App\Services\ReminderService;
use Illuminate\Support\Facades\Schedule;

// Demandes du formulaire du site → prospects (cron : * * * * * php artisan schedule:run).
Schedule::call(fn () => app(LeadImporter::class)->import())->everyFiveMinutes()->name('crm:import-leads')->withoutOverlapping();

// Devis envoyés dont la validité est dépassée → « expiré ».
Schedule::call(fn () => app(QuoteService::class)->expireOutdated())->dailyAt('00:10')->name('crm:expire-quotes');

// Factures périodiques arrivées à échéance → brouillons (jamais émis ni envoyés sans validation).
Schedule::call(fn () => app(RecurringInvoiceService::class)->generateDue())->dailyAt('06:00')->name('crm:recurring-invoices')->withoutOverlapping();

// Coûts récurrents : une facture fournisseur « à vérifier » par échéance arrivée.
Schedule::call(fn () => app(\App\Services\RecurringCostService::class)->generateDue())->dailyAt('06:10')->name('crm:recurring-costs')->withoutOverlapping();

// Factures en retard → relances préparées (envoyées seulement si l'option d'envoi automatique est activée).
// Sites hébergés (export CyberPanel écrit par root vers 05:50) et certificats SSL.
Schedule::command('crm:hosting-sync')->dailyAt('06:20')->name('crm:hosting-sync')->withoutOverlapping();

Schedule::call(fn () => app(ReminderService::class)->plan())->dailyAt('08:00')->name('crm:reminders')->withoutOverlapping();
