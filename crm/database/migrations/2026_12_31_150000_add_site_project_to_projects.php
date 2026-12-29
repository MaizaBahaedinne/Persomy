<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Lien entre un projet du CRM et sa réalisation publiée sur le site (table projects du site, sans clé étrangère). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $t) {
            $t->unsignedInteger('site_project_id')->nullable()->unique()->after('quote_id');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $t) {
            $t->dropUnique(['site_project_id']);
            $t->dropColumn('site_project_id');
        });
    }
};
