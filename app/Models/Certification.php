<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;
use App\Core\Translations;

/** Certifications de l'entreprise (vitrine : accueil et « À propos »). */
final class Certification extends TranslatedModel
{
    protected const TABLE = 'certifications';
    protected const TR_TABLE = 'certification_translations';
    protected const FK = 'certification_id';
    protected const FIELDS = ['title', 'issuer', 'description'];
    protected const MAIN = 'title';

    /** Certifications actives et non expirées, localisées (repli explicite sur une autre langue). */
    public static function published(string $locale): array
    {
        $rows = Db::all(
            'SELECT * FROM certifications
             WHERE is_active = 1 AND (valid_until IS NULL OR valid_until >= CURDATE())
             ORDER BY sort_order, id'
        );
        return self::localize($rows, $locale);
    }

    /** Liste d'administration avec le titre dans la langue par défaut. */
    public static function adminList(string $locale): array
    {
        $rows = Db::all('SELECT * FROM certifications ORDER BY sort_order, id');
        $translations = self::translationsFor(array_column($rows, 'id'));
        foreach ($rows as &$row) {
            $t = Translations::pick($translations[(int) $row['id']] ?? [], $locale, 'title');
            $row['title'] = $t['title'] ?? '(sans titre)';
            $row['issuer'] = $t['issuer'] ?? '';
        }
        unset($row);
        return $rows;
    }

    public static function save(?int $id, array $data, array $translations): int
    {
        return (int) Db::transaction(static function () use ($id, $data, $translations): int {
            $params = [
                'logo' => $data['logo'],
                'url' => $data['url'],
                'year' => $data['year_obtained'],
                'until' => $data['valid_until'],
                'sort' => $data['sort_order'],
                'active' => $data['is_active'] ? 1 : 0,
            ];
            if ($id === null) {
                $id = Db::insert(
                    'INSERT INTO certifications (logo, url, year_obtained, valid_until, sort_order, is_active)
                     VALUES (:logo, :url, :year, :until, :sort, :active)',
                    $params
                );
            } else {
                Db::run(
                    'UPDATE certifications SET logo = :logo, url = :url, year_obtained = :year, valid_until = :until,
                     sort_order = :sort, is_active = :active, updated_at = NOW() WHERE id = :id',
                    $params + ['id' => $id]
                );
            }
            self::saveTranslations($id, $translations);
            return $id;
        });
    }
}
