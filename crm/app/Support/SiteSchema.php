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
        if (!$schema->hasTable('contact_submissions')) {
            $schema->create('contact_submissions', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('name', 100);
                $t->string('email', 190);
                $t->string('company', 150)->default('');
                $t->string('subject', 200)->default('');
                $t->text('message');
                $t->string('locale', 5)->default('fr');
                $t->boolean('consent')->default(false);
                $t->string('status', 12)->default('new');
                $t->string('mail_status', 10)->default('skipped');
                $t->char('ip_hash', 64)->default('');
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        if (!$schema->hasTable('projects')) {
            $schema->create('projects', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('slug', 120)->unique();
                $t->unsignedInteger('category_id')->nullable();
                $t->string('status', 10)->default('draft');
                $t->boolean('is_demo')->default(false);
                $t->boolean('featured')->default(false);
                $t->string('main_image', 80)->nullable();
                $t->string('client_name', 120)->nullable();
                $t->string('client_logo', 80)->nullable();
                $t->string('website_url', 255)->nullable();
                $t->integer('sort_order')->default(0);
                $t->dateTime('published_at')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        if (!$schema->hasTable('services')) {
            $schema->create('services', function (Blueprint $t): void {
                $t->increments('id');
                $t->unsignedInteger('parent_id')->nullable();
                $t->string('slug', 120);
                $t->unique(['parent_id', 'slug']);
                $t->string('icon', 30)->default('code');
                $t->unsignedInteger('project_id')->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        if (!$schema->hasTable('service_translations')) {
            $schema->create('service_translations', function (Blueprint $t): void {
                $t->increments('id');
                $t->unsignedInteger('service_id');
                $t->string('locale', 5);
                $t->string('title', 200)->default('');
                $t->string('summary', 600)->default('');
                $t->string('meta_title', 200)->default('');
                $t->string('meta_description', 320)->default('');
                $t->mediumText('content')->nullable();
                $t->text('faq')->nullable();
                $t->unique(['service_id', 'locale']);
            });
        }

        // Contenus gérés depuis la section « Site web » (copie des migrations SQL du site).
        $simple = [
            'project_categories' => ['project_category_translations', 'category_id', fn (Blueprint $t) => $t->string('name', 150)->default('')],
            'blog_categories' => ['blog_category_translations', 'category_id', fn (Blueprint $t) => $t->string('name', 150)->default('')],
        ];
        foreach ($simple as $table => [$trTable, $fk, $fields]) {
            if (!$schema->hasTable($table)) {
                $schema->create($table, function (Blueprint $t): void {
                    $t->increments('id');
                    $t->string('slug', 120)->unique();
                    $t->integer('sort_order')->default(0);
                    $t->dateTime('created_at')->useCurrent();
                    $t->dateTime('updated_at')->useCurrent();
                });
            }
            self::translations($trTable, $fk, $fields);
        }
        self::translations('project_translations', 'project_id', function (Blueprint $t): void {
            $t->string('title', 200)->default('');
            $t->string('summary', 500)->default('');
            foreach (['description', 'problem', 'solution', 'results'] as $f) {
                $t->text($f)->nullable();
            }
            $t->string('image_alt', 200)->default('');
        });
        if (!$schema->hasTable('certifications')) {
            $schema->create('certifications', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('logo', 80)->nullable();
                $t->string('url', 255)->nullable();
                $t->unsignedSmallInteger('year_obtained')->nullable();
                $t->date('valid_until')->nullable();
                $t->integer('sort_order')->default(0);
                $t->boolean('is_active')->default(true);
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        self::translations('certification_translations', 'certification_id', function (Blueprint $t): void {
            $t->string('title', 200)->default('');
            $t->string('issuer', 200)->default('');
            $t->string('description', 500)->default('');
        });
        if (!$schema->hasTable('blog_posts')) {
            $schema->create('blog_posts', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('slug', 120)->unique();
                $t->unsignedInteger('category_id')->nullable();
                $t->string('status', 10)->default('draft');
                $t->boolean('featured')->default(false);
                $t->string('cover_image', 80)->nullable();
                $t->string('author', 120)->default('');
                $t->dateTime('published_at')->nullable();
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        self::translations('blog_post_translations', 'post_id', function (Blueprint $t): void {
            $t->string('title', 200)->default('');
            $t->string('excerpt', 500)->default('');
            $t->mediumText('content')->nullable();
            $t->string('meta_title', 200)->default('');
            $t->string('meta_description', 320)->default('');
            $t->string('image_alt', 200)->default('');
        });
        if (!$schema->hasTable('testimonials')) {
            $schema->create('testimonials', function (Blueprint $t): void {
                $t->increments('id');
                $t->unsignedInteger('project_id')->nullable()->index();
                $t->unsignedBigInteger('crm_project_id')->nullable()->unique();
                $t->unsignedBigInteger('crm_company_id')->nullable();
                $t->string('author_name', 120);
                $t->string('author_role', 120)->nullable();
                $t->string('company_name', 150)->nullable();
                $t->unsignedTinyInteger('rating');
                $t->text('body');
                $t->string('locale', 5)->default('fr');
                $t->boolean('is_published')->default(false);
                $t->dateTime('published_at')->nullable();
                $t->integer('sort_order')->default(0);
                $t->dateTime('consent_at');
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        if (!$schema->hasTable('pages')) {
            $schema->create('pages', function (Blueprint $t): void {
                $t->increments('id');
                $t->string('slug', 60)->unique();
                $t->boolean('is_active')->default(true);
                $t->dateTime('created_at')->useCurrent();
                $t->dateTime('updated_at')->useCurrent();
            });
        }
        self::translations('page_translations', 'page_id', function (Blueprint $t): void {
            $t->string('title', 200)->default('');
            $t->string('meta_title', 200)->default('');
            $t->string('meta_description', 320)->default('');
            $t->text('intro')->nullable();
            $t->mediumText('content')->nullable();
        });
    }

    private static function translations(string $table, string $fk, \Closure $fields): void
    {
        $schema = Schema::connection('site');
        if ($schema->hasTable($table)) {
            return;
        }
        $schema->create($table, function (Blueprint $t) use ($fk, $fields): void {
            $t->increments('id');
            $t->unsignedInteger($fk);
            $t->string('locale', 5);
            $fields($t);
            $t->unique([$fk, 'locale']);
        });
    }
}
