<?php

namespace App\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Copie minimale des tables du site vitrine lues par le CRM, pour les tests et le développement local.
 * En production, ces tables sont créées par les migrations du site (database/migrations/*.sql), jamais par le CRM.
 */
final class SiteSchema
{
    public static function create(): void
    {
        $schema = Schema::connection('site');
        if (!$schema->hasTable('admins')) {
            $schema->create('admins', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('email', 190)->unique();
                $t->string('name', 120);
                $t->string('password_hash');
                $t->string('role', 10)->default('admin');
                $t->boolean('is_active')->default(true);
                $t->dateTime('last_login_at')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        if (!$schema->hasTable('site_settings')) {
            $schema->create('site_settings', function (Blueprint $t): void {
                $t->string('setting_key', 100)->primary();
                $t->text('setting_value')->nullable();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
    }
}
