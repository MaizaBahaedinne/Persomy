<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Repères de prix internes d'un article (jamais imprimés) : fourchette de marché, base du prix, note. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->decimal('market_min', 15, 3)->nullable()->after('purchase_price');
            $t->decimal('market_max', 15, 3)->nullable()->after('market_min');
            $t->string('price_basis', 10)->nullable()->after('market_max'); // current | market | estimate
            $t->text('internal_notes')->nullable()->after('price_basis');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $t) {
            $t->dropColumn(['market_min', 'market_max', 'price_basis', 'internal_notes']);
        });
    }
};
