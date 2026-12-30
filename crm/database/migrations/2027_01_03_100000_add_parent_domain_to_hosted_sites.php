<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hosted_sites', function (Blueprint $t) {
            $t->string('parent_domain', 190)->nullable()->after('domain'); // site principal d'un sous-domaine (« Child Domain » CyberPanel)
        });
    }

    public function down(): void
    {
        Schema::table('hosted_sites', function (Blueprint $t) {
            $t->dropColumn('parent_domain');
        });
    }
};
