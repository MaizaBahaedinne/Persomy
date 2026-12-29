<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2a — catalogue et devis. Montants en decimal(15,3) : arrondis au nombre de décimales de la devise
 * du document (3 pour le TND) par App\Services\DocumentCalculator.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('sku', 40)->nullable()->unique();
            $t->string('type', 10)->default('service');        // service | product
            $t->unsignedInteger('site_service_id')->nullable()->unique(); // services.id du site : titre et résumé repris
            $t->string('name_fr', 200)->nullable();
            $t->string('name_en', 200)->nullable();
            $t->string('name_ar', 200)->nullable();
            $t->text('description_fr')->nullable();
            $t->text('description_en')->nullable();
            $t->text('description_ar')->nullable();
            $t->string('unit', 20)->default('unit');           // clé traduite : unit, hour, day, month, year, flat
            $t->decimal('price', 15, 3)->default(0);           // HT, devise de base
            $t->decimal('purchase_price', 15, 3)->nullable();  // coût, pour la marge
            $t->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('quotes', function (Blueprint $t) {
            $t->id();
            $t->string('number', 30)->nullable()->index();     // attribué à l'envoi ; partagé par les versions
            $t->unsignedSmallInteger('version')->default(1);
            $t->foreignId('previous_id')->nullable()->constrained('quotes')->nullOnDelete();
            $t->string('status', 12)->default('draft');        // draft | pending | sent | accepted | refused | expired | superseded
            $t->foreignId('company_id')->constrained('companies');
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->foreignId('lead_id')->nullable()->constrained('leads')->nullOnDelete();
            $t->string('title', 200)->nullable();
            $t->string('locale', 2)->default('fr');
            $t->char('currency', 3)->default('TND');
            $t->date('issue_date');
            $t->date('valid_until');
            $t->decimal('discount_percent', 5, 2)->default(0); // remise globale, répartie avant TVA
            $t->decimal('subtotal', 15, 3)->default(0);        // somme des lignes HT après remise de ligne
            $t->decimal('discount_total', 15, 3)->default(0);
            $t->decimal('net_total', 15, 3)->default(0);       // HT après remise globale
            $t->decimal('tax_total', 15, 3)->default(0);
            $t->decimal('total', 15, 3)->default(0);           // TTC
            $t->json('tax_breakdown')->nullable();             // [{rate, base, tax, mention}]
            $t->text('notes')->nullable();                     // imprimées sur le devis
            $t->text('terms')->nullable();                     // conditions
            $t->text('internal_notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('approval_comment', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('decided_at')->nullable();           // acceptation ou refus
            $t->string('decided_by', 150)->nullable();         // nom saisi (client) ou utilisateur
            $t->string('decided_ip', 45)->nullable();
            $t->string('decision_comment', 500)->nullable();
            $t->timestamps();
            $t->index(['status', 'valid_until']);
        });

        Schema::create('quote_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('quote_id')->constrained('quotes')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('kind', 8)->default('item');            // item | section
            $t->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $t->text('description');
            $t->decimal('quantity', 12, 3)->default(1);
            $t->string('unit', 20)->nullable();
            $t->decimal('unit_price', 15, 3)->default(0);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
            $t->decimal('tax_rate', 6, 3)->default(0);         // taux figé sur la ligne
            $t->decimal('line_total', 15, 3)->default(0);      // HT après remise de ligne
            $t->decimal('unit_cost', 15, 3)->nullable();       // coût figé (marge)
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quote_lines');
        Schema::dropIfExists('quotes');
        Schema::dropIfExists('products');
    }
};
