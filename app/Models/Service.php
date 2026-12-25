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

    /** Services actifs localisés pour le site public ; 'has_page' : la page du service est publiée. */
    public static function localized(string $locale): array
    {
        $rows = Db::all('SELECT * FROM services WHERE is_active = 1 ORDER BY sort_order, id');
        $withPage = self::idsWithPage();
        foreach ($rows as &$row) {
            $row['has_page'] = isset($withPage[(int) $row['id']]);
        }
        unset($row);
        return self::localize($rows, $locale);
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
     * Null si le service n'existe pas, est inactif ou n'a pas encore de contenu validé.
     */
    public static function pageBySlug(string $slug, string $locale): ?array
    {
        $row = Db::one('SELECT * FROM services WHERE slug = :slug AND is_active = 1', ['slug' => $slug]);
        if ($row === null) {
            return null;
        }
        $t = \App\Core\Translations::pick(self::translationsFor([(int) $row['id']])[(int) $row['id']] ?? [], $locale, 'content');
        if ($t === null || has_draft_marker((string) $t['content'])) {
            return null;
        }
        $row['t'] = $t;
        return $row;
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
