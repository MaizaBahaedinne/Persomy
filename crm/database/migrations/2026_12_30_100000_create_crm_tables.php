<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 1 — CRM : sociétés, contacts, étapes du pipeline, prospects, activités, calendrier, accès espace client.
 * Toutes les tables reçoivent le préfixe crm_ (connexion par défaut).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $t) {
            $t->id();
            $t->string('name', 150);
            $t->string('type', 12)->default('company');          // company | individual | foreign
            $t->string('status', 12)->default('prospect');       // prospect | client | inactive
            $t->string('tax_id', 40)->nullable();                // matricule fiscal
            $t->string('email', 150)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('website', 150)->nullable();
            $t->string('address', 300)->nullable();               // adresse de facturation
            $t->string('city', 80)->nullable();
            $t->string('postal_code', 20)->nullable();
            $t->char('country', 2)->default('TN');
            $t->string('locale', 2)->default('fr');               // langue des documents
            $t->char('currency', 3)->default('TND');
            $t->unsignedSmallInteger('payment_terms_days')->nullable();
            $t->boolean('withholding_tax')->default(false);       // soumis à retenue à la source
            $t->string('site_client_name', 120)->nullable()->index(); // projects.client_name du site
            $t->string('site_logo', 80)->nullable();              // projects.client_logo du site
            $t->string('source', 20)->default('manual');          // manual | website | site_projects
            $t->text('notes')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['status', 'name']);
        });

        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('company_id')->nullable()->constrained('companies')->cascadeOnDelete();
            $t->string('first_name', 80)->nullable();
            $t->string('last_name', 80);
            $t->string('job_title', 100)->nullable();
            $t->string('email', 150)->nullable()->index();
            $t->string('phone', 40)->nullable();
            $t->string('locale', 2)->default('fr');
            $t->boolean('is_primary')->default(false);
            $t->text('notes')->nullable();
            $t->timestamps();
        });

        Schema::create('pipeline_stages', function (Blueprint $t) {
            $t->id();
            $t->string('name_fr', 60);
            $t->string('name_en', 60);
            $t->string('name_ar', 60);
            $t->unsignedTinyInteger('probability')->default(0);
            $t->string('kind', 6)->default('open');               // open | won | lost
            $t->unsignedSmallInteger('sort_order')->default(0);
            $t->timestamps();
        });

        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->string('source', 20)->default('manual');          // manual | website
            $t->unsignedInteger('submission_id')->nullable()->unique(); // contact_submissions.id du site
            $t->foreignId('stage_id')->constrained('pipeline_stages');
            $t->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $t->foreignId('contact_id')->nullable()->constrained('contacts')->nullOnDelete();
            $t->string('company_name', 150)->nullable();          // tant que le prospect n'est pas converti
            $t->string('contact_name', 150)->nullable();
            $t->string('email', 150)->nullable();
            $t->string('phone', 40)->nullable();
            $t->string('locale', 2)->default('fr');
            $t->text('need')->nullable();
            $t->decimal('budget', 15, 3)->nullable();
            $t->char('currency', 3)->default('TND');
            $t->unsignedTinyInteger('probability')->default(0);
            $t->date('next_action_on')->nullable();
            $t->string('lost_reason', 300)->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['stage_id', 'updated_at']);
        });

        Schema::create('activities', function (Blueprint $t) {
            $t->id();
            $t->string('type', 10);                               // call | email | meeting | note
            $t->string('subject', 200);
            $t->text('body')->nullable();
            $t->timestamp('happened_at');
            $t->morphs('related');                                // company | contact | lead
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('events', function (Blueprint $t) {
            $t->id();
            $t->string('title', 200);
            $t->text('description')->nullable();
            $t->string('location', 200)->nullable();
            $t->dateTime('starts_at');
            $t->dateTime('ends_at');
            $t->boolean('all_day')->default(false);
            $t->nullableMorphs('related');
            $t->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $t->timestamps();
            $t->index(['user_id', 'starts_at']);
        });

        Schema::table('users', function (Blueprint $t) {
            // Flux iCal privé (lecture seule) : jeton secret révocable.
            $t->string('ical_token', 64)->nullable()->unique();
        });

        Schema::create('client_accounts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('contact_id')->unique()->constrained('contacts')->cascadeOnDelete();
            $t->string('email', 150)->unique();
            $t->string('password')->nullable();                   // défini par le client via son lien d'invitation
            $t->boolean('is_active')->default(true);
            $t->rememberToken();
            $t->timestamp('last_login_at')->nullable();
            $t->timestamps();
        });

        Schema::create('client_password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_password_reset_tokens');
        Schema::dropIfExists('client_accounts');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('ical_token'));
        Schema::dropIfExists('events');
        Schema::dropIfExists('activities');
        Schema::dropIfExists('leads');
        Schema::dropIfExists('pipeline_stages');
        Schema::dropIfExists('contacts');
        Schema::dropIfExists('companies');
    }
};
