<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

final class Service extends TranslatedModel
{
    protected const TABLE = 'services';
    protected const TR_TABLE = 'service_translations';
    protected const FK = 'service_id';
    protected const FIELDS = ['title', 'summary', 'meta_title', 'meta_description', 'content', 'faq'];
    protected const MAIN = 'title';

    public const ICONS = [
        'web' => 'Site web',
        'code' => 'Logiciel (code)',
        'cloud' => 'Cloud',
        'ai' => 'Intelligence artificielle',
        'automation' => 'Automatisation',
        'consulting' => 'Conseil',
    ];

    /**
     * Services principaux actifs localisés pour le site public, chacun avec ses sous-services actifs ('children').
     * 'has_page' : la page est publiée ; 'path' : chemin de la page (services/parent/sous-service pour un sous-service).
     */
    public static function localized(string $locale): array
    {
        $rows = Db::all('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id');
        $withPage = self::idsWithPage();
        $slugs = array_column($rows, 'slug', 'id');
        foreach ($rows as &$row) {
            $row['has_page'] = isset($withPage[(int) $row['id']]);
            $row['path'] = 'services/' . (empty($row['parent_id']) ? '' : ($slugs[(int) $row['parent_id']] ?? '') . '/') . $row['slug'];
        }
        unset($row);
        $rows = self::localize($rows, $locale);
        $children = [];
        foreach ($rows as $row) {
            if (!empty($row['parent_id'])) {
                $children[(int) $row['parent_id']][] = $row;
            }
        }
        $out = [];
        foreach ($rows as $row) {
            if (empty($row['parent_id'])) {
                $row['children'] = $children[(int) $row['id']] ?? [];
                $out[] = $row;
            }
        }
        // Un sous-service dont le parent est inactif n'est pas publié.
        return $out;
    }

    /** Toutes les pages publiées (services et sous-services), à plat : sitemap, llms.txt. */
    public static function publishedPages(string $locale): array
    {
        $out = [];
        foreach (self::localized($locale) as $service) {
            $out[] = $service;
            foreach ($service['children'] as $child) {
                $out[] = $child;
            }
        }
        return array_values(array_filter($out, static fn(array $s): bool => !empty($s['has_page'])));
    }

    /**
     * Identifiants des services dont la page est publiable : contenu renseigné, sans marqueur de brouillon.
     *
     * @return array<int,true>
     */
    public static function idsWithPage(): array
    {
        $out = [];
        foreach (Db::all("SELECT service_id, content FROM service_translations WHERE content IS NOT NULL AND content <> ''") as $r) {
            if (trim((string) $r['content']) !== '' && !has_draft_marker((string) $r['content'])) {
                $out[(int) $r['service_id']] = true;
            }
        }
        return $out;
    }

    /**
     * Page publique d'un service actif : traduction choisie sur le contenu (repli explicite sur une autre langue).
     * Sans $parentSlug : service principal ; avec : sous-service de ce parent (parent actif lui aussi).
     * Null si le service n'existe pas à cette adresse, est inactif ou n'a pas encore de contenu validé.
     */
    public static function pageBySlug(string $slug, string $locale, ?string $parentSlug = null): ?array
    {
        $parent = null;
        if ($parentSlug === null) {
            $row = Db::one('SELECT * FROM services WHERE slug = :slug AND is_active = 1 AND parent_id IS NULL', ['slug' => $slug]);
        } else {
            $parent = Db::one('SELECT * FROM services WHERE slug = :slug AND is_active = 1 AND parent_id IS NULL', ['slug' => $parentSlug]);
            $row = $parent === null ? null : Db::one(
                'SELECT * FROM services WHERE slug = :slug AND is_active = 1 AND parent_id = :parent',
                ['slug' => $slug, 'parent' => (int) $parent['id']]
            );
        }
        if ($row === null) {
            return null;
        }
        $t = \App\Core\Translations::pick(self::translationsFor([(int) $row['id']])[(int) $row['id']] ?? [], $locale, 'content');
        if ($t === null || has_draft_marker((string) $t['content'])) {
            return null;
        }
        $row['t'] = $t;
        $row['path'] = 'services/' . ($parent !== null ? $parent['slug'] . '/' : '') . $row['slug'];
        if ($parent !== null) {
            $pt = \App\Core\Translations::pick(self::translationsFor([(int) $parent['id']])[(int) $parent['id']] ?? [], $locale, 'title');
            $parent['title'] = (string) ($pt['title'] ?? '');
            $parent['has_page'] = isset(self::idsWithPage()[(int) $parent['id']]);
            $parent['path'] = 'services/' . $parent['slug'];
            $row['parent'] = $parent;
            $row['children'] = [];
        } else {
            $row['children'] = self::childrenOf((int) $row['id'], (string) $row['slug'], $locale);
        }
        return $row;
    }

    /** Sous-services actifs d'un service, localisés, avec 'has_page' et 'path'. */
    public static function childrenOf(int $id, string $parentSlug, string $locale): array
    {
        $rows = Db::all('SELECT * FROM services WHERE parent_id = :id AND is_active = 1 ORDER BY sort_order, id', ['id' => $id]);
        $withPage = self::idsWithPage();
        foreach ($rows as &$row) {
            $row['has_page'] = isset($withPage[(int) $row['id']]);
            $row['path'] = 'services/' . $parentSlug . '/' . $row['slug'];
        }
        unset($row);
        return self::localize($rows, $locale);
    }

    /**
     * Ancienne adresse d'un service devenu sous-service (/services/{slug}) : chemin de sa nouvelle page, pour une
     * redirection permanente. Null si ce n'est pas un sous-service actif d'un parent actif.
     */
    public static function movedPath(string $slug): ?string
    {
        $rows = Db::all(
            'SELECT c.slug, p.slug AS parent_slug FROM services c JOIN services p ON p.id = c.parent_id
             WHERE c.slug = :slug AND c.is_active = 1 AND p.is_active = 1 AND p.parent_id IS NULL',
            ['slug' => $slug]
        );
        // Ambigu si plusieurs services ont un sous-service de ce nom : pas de redirection.
        return count($rows) === 1 ? 'services/' . $rows[0]['parent_slug'] . '/' . $rows[0]['slug'] : null;
    }

    /** Identifiant d'URL unique parmi les services de même niveau (même parent). */
    public static function slugExists(string $slug, ?int $exceptId = null): bool
    {
        $parent = $exceptId ? Db::val('SELECT parent_id FROM services WHERE id = :id', ['id' => $exceptId]) : null;
        return Db::val(
            'SELECT id FROM services WHERE slug = :slug AND id <> :id AND ' . ($parent === null ? 'parent_id IS NULL' : 'parent_id = :parent') . ' LIMIT 1',
            ['slug' => $slug, 'id' => (int) $exceptId] + ($parent === null ? [] : ['parent' => (int) $parent])
        ) !== null;
    }

    /** Liste d'administration avec le titre dans la langue par défaut. */
    public static function adminList(string $locale): array
    {
        $rows = Db::all('SELECT * FROM services ORDER BY sort_order, id');
        $translations = self::translationsFor(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $t = \App\Core\Translations::pick($translations[(int) $row['id']] ?? [], $locale, 'title');
            $row['title'] = $t['title'] ?? '(sans titre)';
        }
        return $rows;
    }

    public static function save(?int $id, array $data, array $translations): int
    {
        return (int) Db::transaction(static function () use ($id, $data, $translations): int {
            $params = [
                'slug' => $data['slug'],
                'icon' => $data['icon'],
                'sort' => $data['sort_order'],
                'active' => $data['is_active'] ? 1 : 0,
                'project' => $data['project_id'] ?? null,
            ];
            if ($id === null) {
                $id = Db::insert(
                    'INSERT INTO services (slug, icon, project_id, sort_order, is_active) VALUES (:slug, :icon, :project, :sort, :active)',
                    $params
                );
            } else {
                Db::run(
                    'UPDATE services SET slug = :slug, icon = :icon, project_id = :project, sort_order = :sort, is_active = :active, updated_at = NOW() WHERE id = :id',
                    $params + ['id' => $id]
                );
            }
            self::saveTranslations($id, $translations);
            return $id;
        });
    }
}
