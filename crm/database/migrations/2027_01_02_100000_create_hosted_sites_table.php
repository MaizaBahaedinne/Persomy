<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Sites hébergés sur le serveur (liste CyberPanel exportée par root, lue par le CRM) et leur facturation. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hosted_sites', function (Blueprint $t) {
            $t->id();
            $t->string('domain', 190)->unique();
            $t->string('panel_user', 60)->nullable();       // compte CyberPanel propriétaire
            $t->string('package', 60)->nullable();
            $t->string('state', 20)->nullable();            // Active | Suspended…
            $t->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $t->string('billing', 10)->default('unknown'); // unknown | billed | internal | free
            $t->foreignId('recurring_invoice_id')->nullable()->constrained('recurring_invoices')->nullOnDelete();
            $t->text('notes')->nullable();
            $t->timestamp('ssl_expires_at')->nullable();
            $t->string('ssl_issuer', 120)->nullable();
            $t->string('ssl_error', 190)->nullable();
            $t->timestamp('ssl_checked_at')->nullable();
            $t->timestamp('seen_at')->nullable();           // dernière présence dans l'export
            $t->timestamp('missing_since')->nullable();     // absent de l'export depuis
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosted_sites');
    }
};
