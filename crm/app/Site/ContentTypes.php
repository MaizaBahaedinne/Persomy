<?php

namespace App\Site;

/**
 * Contenus du site vitrine gérés depuis le CRM (même base : une modification est visible en ligne aussitôt).
 * Reprend exactement les tables, limites et règles de l'ancien espace /admin du site.
 *
 * Champs de base : nom => [type, options]. Types : slug, status, bool, sort, text, url, year, date, datetime, select.
 * Champs traduits : nom => [longueur max, text|textarea, lignes]. Images : colonne => dossier de public/uploads.
 */
final class ContentTypes
{
    public const ICONS = ['web', 'code', 'cloud', 'ai', 'automation', 'consulting'];

    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        return [
            'realisations' => [
                'table' => 'projects', 'tr_table' => 'project_translations', 'fk' => 'project_id', 'main' => 'title',
                'publish' => 'status', 'published_at' => 'auto', 'order' => [['sort_order', 'asc'], ['id', 'desc']],
                'fields' => [
                    'slug' => ['slug'], 'category_id' => ['select', 'project_categories'], 'status' => ['status'],
                    'client_name' => ['text', 120], 'website_url' => ['url'], 'is_demo' => ['bool'], 'featured' => ['bool'], 'sort_order' => ['sort'],
                ],
                'images' => ['main_image' => 'projects', 'client_logo' => 'clients'],
                'tr' => [
                    'title' => [200, 'text'], 'summary' => [500, 'textarea', 3], 'description' => [8000, 'textarea', 6],
                    'problem' => [8000, 'textarea', 5], 'solution' => [8000, 'textarea', 5], 'results' => [8000, 'textarea', 5],
                    'image_alt' => [200, 'text'],
                ],
            ],
            'project-categories' => [
                'table' => 'project_categories', 'tr_table' => 'project_category_translations', 'fk' => 'category_id', 'main' => 'name',
                'order' => [['sort_order', 'asc'], ['id', 'asc']],
                'fields' => ['slug' => ['slug'], 'sort_order' => ['sort']],
                'images' => [], 'tr' => ['name' => [150, 'text']],
            ],
            'services' => [
                'table' => 'services', 'tr_table' => 'service_translations', 'fk' => 'service_id', 'main' => 'title',
                'publish' => 'is_active', 'order' => [['sort_order', 'asc'], ['id', 'asc']], 'reserved' => ['other'],
                'fields' => [
                    'slug' => ['slug'], 'parent_id' => ['select', 'parent_services'], 'icon' => ['select', 'icons'],
                    'project_id' => ['select', 'realisations'], 'is_active' => ['bool'], 'sort_order' => ['sort'],
                ],
                'images' => [],
                'tr' => [
                    'title' => [200, 'text'], 'summary' => [600, 'textarea', 3], 'meta_title' => [200, 'text'],
                    'meta_description' => [320, 'textarea', 2], 'content' => [20000, 'textarea', 18], 'faq' => [8000, 'textarea', 12],
                ],
            ],
            'certifications' => [
                'table' => 'certifications', 'tr_table' => 'certification_translations', 'fk' => 'certification_id', 'main' => 'title',
                'publish' => 'is_active', 'order' => [['sort_order', 'asc'], ['id', 'asc']],
                'fields' => ['url' => ['url'], 'year_obtained' => ['year'], 'valid_until' => ['date'], 'is_active' => ['bool'], 'sort_order' => ['sort']],
                'images' => ['logo' => 'certifications'],
                'tr' => ['title' => [200, 'text'], 'issuer' => [200, 'text']],
            ],
            'blog' => [
                'table' => 'blog_posts', 'tr_table' => 'blog_post_translations', 'fk' => 'post_id', 'main' => 'title',
                'publish' => 'status', 'published_at' => 'field', 'order' => [['published_at', 'desc'], ['id', 'desc']],
                'fields' => [
                    'slug' => ['slug'], 'category_id' => ['select', 'blog_categories'], 'status' => ['status'],
                    'author' => ['text', 120], 'published_at' => ['datetime'], 'featured' => ['bool'],
                ],
                'images' => ['cover_image' => 'blog'],
                'tr' => [
                    'title' => [200, 'text'], 'excerpt' => [500, 'textarea', 3], 'content' => [60000, 'textarea', 18],
                    'image_alt' => [200, 'text'], 'meta_title' => [200, 'text'], 'meta_description' => [320, 'textarea', 2],
                ],
            ],
            'blog-categories' => [
                'table' => 'blog_categories', 'tr_table' => 'blog_category_translations', 'fk' => 'category_id', 'main' => 'name',
                'order' => [['sort_order', 'asc'], ['id', 'asc']],
                'fields' => ['slug' => ['slug'], 'sort_order' => ['sort']],
                'images' => [], 'tr' => ['name' => [150, 'text']],
            ],
            'pages' => [
                'table' => 'pages', 'tr_table' => 'page_translations', 'fk' => 'page_id', 'main' => 'title',
                'publish' => 'is_active', 'fixed' => true, 'order' => [['id', 'asc']],
                'fields' => ['is_active' => ['bool']],
                'images' => [],
                'tr' => [
                    'title' => [200, 'text'], 'meta_title' => [200, 'text'], 'meta_description' => [320, 'textarea', 2],
                    'intro' => [1500, 'textarea', 3], 'content' => [30000, 'textarea', 14],
                ],
            ],
        ];
    }

    /** @return array<string,mixed> */
    public static function get(string $type): array
    {
        $types = self::all();
        abort_unless(isset($types[$type]), 404);
        return $types[$type] + ['type' => $type, 'publish' => null, 'published_at' => null, 'reserved' => [], 'fixed' => false];
    }

    /** Adresse publique de l'élément sur le site (null s'il n'a pas de page propre ou n'est pas publié). */
    public static function publicUrl(array $def, object $row, string $locale = 'fr'): ?string
    {
        $path = match ($def['type']) {
            'realisations' => $row->status === 'published' ? 'portfolio/' . $row->slug : null,
            'blog' => $row->status === 'published' ? 'blog/' . $row->slug : null,
            'services' => $row->is_active ? self::servicePath($row) : null,
            'pages' => $row->is_active ? ['home' => '', 'about' => 'about', 'services' => 'services', 'portfolio' => 'portfolio', 'contact' => 'contact', 'legal' => 'legal', 'privacy' => 'privacy'][$row->slug] ?? null : null,
            default => null,
        };
        return $path === null ? null : rtrim(config('app.site_url') . '/' . $locale . '/' . $path, '/');
    }

    /** services/{slug}, ou services/{parent}/{slug} pour un sous-service (null si le parent est masqué). */
    private static function servicePath(object $row): ?string
    {
        if (empty($row->parent_id)) {
            return 'services/' . $row->slug;
        }
        $parent = ContentRepository::db()->table('services')->where('id', $row->parent_id)->first(['slug', 'is_active']);
        return $parent && $parent->is_active ? 'services/' . $parent->slug . '/' . $row->slug : null;
    }

    public static function pattern(): string
    {
        return implode('|', array_map('preg_quote', array_keys(self::all())));
    }
}
