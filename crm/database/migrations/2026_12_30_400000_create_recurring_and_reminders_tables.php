<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2c : modèles de factures périodiques (chaque échéance crée un brouillon) et relances des factures en retard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_invoices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->string('title', 200)->nullable();              // {period} et {month} remplacés à chaque échéance
            $t->string('locale', 2)->default('fr');
            $t->char('currency', 3);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->json('lines');                                 // lignes du modèle (comme la saisie d'une facture)
            $t->text('notes')->nullable();
            $t->text('terms')->nullable();
            $t->text('internal_notes')->nullable();
            $t->unsignedSmallInteger('interval_count')->default(1);
            $t->string('interval_unit', 5)->default('month'); // day | month
            $t->date('start_date');
            $t->date('next_date');
            $t->date('end_date')->nullable();
            $t->unsignedInteger('max_occurrences')->nullable();
            $t->unsignedInteger('occurrences')->default(0);
            $t->boolean('is_active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['is_active', 'next_date']);
        });

        Schema::table('invoices', function (Blueprint $t) {
            $t->foreignId('recurring_invoice_id')->nullable()->after('invoice_id')->constrained('recurring_invoices')->nullOnDelete();
        });

        Schema::create('reminders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->unsignedTinyInteger('level');                  // 1, 2, 3… selon le scénario des paramètres
            $t->date('due_on');
            $t->string('status', 10)->default('pending');      // pending | sent | skipped
            $t->string('channel', 10)->nullable();             // email | manual
            $t->string('recipient', 190)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->foreignId('sent_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->unique(['invoice_id', 'level']);
            $t->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
        Schema::table('invoices', function (Blueprint $t) {
            $t->dropConstrainedForeignId('recurring_invoice_id');
        });
        Schema::dropIfExists('recurring_invoices');
    }
};
