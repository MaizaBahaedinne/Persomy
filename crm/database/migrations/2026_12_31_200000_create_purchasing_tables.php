<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 4 : achats — fournisseurs, bons de commande (validation au-delà d'un seuil), factures fournisseurs et
 * leurs règlements, coûts récurrents ; chaque achat peut être imputé à un projet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('category', 20)->nullable();
            $t->string('tax_id', 40)->nullable();
            $t->string('contact_name', 120)->nullable();
            $t->string('email', 190)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('website', 190)->nullable();
            $t->text('address')->nullable();
            $t->string('city', 80)->nullable();
            $t->char('country', 2)->default('TN');
            $t->char('currency', 3);
            $t->unsignedSmallInteger('payment_terms_days')->nullable();
            $t->string('bank_name', 100)->nullable();
            $t->string('rib', 40)->nullable();
            $t->string('iban', 40)->nullable();
            $t->boolean('withholding_tax')->default(false);   // retenue à la source à opérer sur ses factures
            $t->text('notes')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
            $t->index('name');
        });

        Schema::create('purchase_orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 40)->nullable()->unique();   // BC-AAAA-NNNN, attribué à la finalisation
            $t->string('status', 12)->default('draft');      // draft | pending | approved | sent | received | cancelled
            $t->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->string('title', 200)->nullable();
            $t->string('locale', 2)->default('fr');
            $t->char('currency', 3);
            $t->date('issue_date');
            $t->date('expected_on')->nullable();
            $t->decimal('discount_percent', 5, 2)->default(0);
            $t->decimal('subtotal', 15, 3)->default(0);
            $t->decimal('discount_total', 15, 3)->default(0);
            $t->decimal('net_total', 15, 3)->default(0);
            $t->decimal('tax_total', 15, 3)->default(0);
            $t->decimal('total', 15, 3)->default(0);
            $t->json('tax_breakdown')->nullable();
            $t->text('notes')->nullable();
            $t->text('terms')->nullable();
            $t->text('internal_notes')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('approved_at')->nullable();
            $t->string('approval_comment', 500)->nullable();
            $t->timestamp('sent_at')->nullable();
            $t->timestamp('received_at')->nullable();
            $t->timestamps();
            $t->index('status');
        });

        Schema::create('purchase_order_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_order_id')->constrained('purchase_orders')->cascadeOnDelete();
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

        Schema::create('recurring_costs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->string('label', 200);
            $t->string('category', 20)->nullable();
            $t->char('currency', 3);
            $t->decimal('net_amount', 15, 3);
            $t->decimal('tax_rate', 6, 3)->default(0);
            $t->unsignedSmallInteger('interval_count')->default(1);
            $t->string('interval_unit', 5)->default('month');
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

        Schema::create('supplier_invoices', function (Blueprint $t) {
            $t->id();
            $t->string('status', 10)->default('to_pay');     // draft (à vérifier) | to_pay | partial | paid
            $t->foreignId('supplier_id')->constrained('suppliers')->restrictOnDelete();
            $t->foreignId('purchase_order_id')->nullable()->constrained('purchase_orders')->nullOnDelete();
            $t->foreignId('project_id')->nullable()->constrained('projects')->nullOnDelete();
            $t->foreignId('recurring_cost_id')->nullable()->constrained('recurring_costs')->nullOnDelete();
            $t->string('reference', 80)->nullable();          // numéro de la facture chez le fournisseur
            $t->string('label', 200)->nullable();
            $t->string('category', 20)->nullable();
            $t->date('issue_date');
            $t->date('due_date')->nullable();
            $t->char('currency', 3);
            $t->json('tax_breakdown')->nullable();             // [{rate, base, tax}]
            $t->decimal('net_total', 15, 3)->default(0);
            $t->decimal('tax_total', 15, 3)->default(0);
            $t->decimal('stamp_amount', 15, 3)->default(0);
            $t->decimal('total', 15, 3)->default(0);
            $t->decimal('paid_total', 15, 3)->default(0);
            $t->decimal('withholding_total', 15, 3)->default(0);
            $t->string('file_path', 255)->nullable();
            $t->string('file_name', 190)->nullable();
            $t->text('notes')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index('status');
            $t->index('due_date');
            $t->unique(['supplier_id', 'reference']);
        });

        Schema::create('supplier_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('supplier_invoice_id')->constrained('supplier_invoices')->restrictOnDelete();
            $t->date('paid_on');
            $t->string('method', 12);
            $t->decimal('amount', 15, 3)->default(0);
            $t->decimal('withholding_amount', 15, 3)->default(0);
            $t->string('withholding_ref', 80)->nullable();    // n° du certificat de retenue remis au fournisseur
            $t->string('reference', 120)->nullable();
            $t->string('notes', 500)->nullable();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('supplier_payments');
        Schema::dropIfExists('supplier_invoices');
        Schema::dropIfExists('recurring_costs');
        Schema::dropIfExists('purchase_order_lines');
        Schema::dropIfExists('purchase_orders');
        Schema::dropIfExists('suppliers');
    }
};
