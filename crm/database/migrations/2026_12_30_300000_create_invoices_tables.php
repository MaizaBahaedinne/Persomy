<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 2b : factures, factures d'acompte, avoirs et paiements.
 * Une facture émise est figée (numéro, montants, PDF archivé avec son empreinte) : on la corrige par un avoir.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $t) {
            $t->id();
            $t->string('type', 12)->default('invoice');        // invoice | deposit | credit_note
            $t->string('number', 40)->nullable()->unique();    // attribué à l'émission
            $t->string('status', 12)->default('draft');        // draft | issued | partial | paid | credited
            $t->foreignId('company_id')->constrained('companies')->restrictOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->foreignId('quote_id')->nullable()->constrained('quotes')->nullOnDelete();
            $t->foreignId('invoice_id')->nullable()->constrained('invoices')->restrictOnDelete(); // avoir → facture
            $t->string('title', 200)->nullable();
            $t->string('locale', 2)->default('fr');
            $t->char('currency', 3);
            $t->date('issue_date');
            $t->date('due_date')->nullable();
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->decimal('subtotal', 15, 3)->default(0);
            $t->decimal('discount_total', 15, 3)->default(0);
            $t->decimal('deposit_total', 15, 3)->default(0);   // acomptes déduits (HT)
            $t->decimal('net_total', 15, 3)->default(0);
            $t->decimal('tax_total', 15, 3)->default(0);
            $t->decimal('total', 15, 3)->default(0);           // TTC hors timbre
            $t->decimal('stamp_amount', 15, 3)->default(0);
            $t->decimal('grand_total', 15, 3)->default(0);     // TTC + timbre
            $t->json('tax_breakdown')->nullable();
            $t->json('deductions')->nullable();                // [{invoice_id, number, rate, base}]
            $t->decimal('paid_total', 15, 3)->default(0);
            $t->decimal('withholding_total', 15, 3)->default(0);
            $t->decimal('credited_total', 15, 3)->default(0);
            $t->text('notes')->nullable();
            $t->text('terms')->nullable();
            $t->text('internal_notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('issued_at')->nullable();
            $t->foreignId('issued_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('pdf_path', 255)->nullable();
            $t->char('pdf_sha256', 64)->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
            $t->index(['type', 'status']);
            $t->index(['status', 'due_date']);
        });

        Schema::create('invoice_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices')->cascadeOnDelete();
            $t->unsignedSmallInteger('position')->default(0);
            $t->string('kind', 8)->default('item');
            $t->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $t->text('description');
            $t->decimal('quantity', 12, 3)->default(1);
            $t->string('unit', 20)->nullable();
            $t->decimal('unit_price', 15, 3)->default(0);
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->foreignId('tax_rate_id')->nullable()->constrained('tax_rates')->nullOnDelete();
            $t->decimal('tax_rate', 6, 3)->default(0);
            $t->decimal('line_total', 15, 3)->default(0);
            $t->decimal('unit_cost', 15, 3)->nullable();
        });

        Schema::create('payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $t->date('paid_on');
            $t->string('method', 12);                          // transfer | cheque | cash | card | paypal | other
            $t->decimal('amount', 15, 3);                      // montant encaissé
            $t->decimal('withholding_amount', 15, 3)->default(0); // retenue à la source
            $t->string('withholding_ref', 80)->nullable();     // n° du certificat de retenue
            $t->string('reference', 120)->nullable();          // n° de virement, de chèque…
            $t->string('notes', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('paid_on');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('invoice_lines');
        Schema::dropIfExists('invoices');
    }
};
