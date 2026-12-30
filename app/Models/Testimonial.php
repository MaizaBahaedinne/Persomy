<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Db;

/**
 * Avis clients (table testimonials), déposés depuis l'espace client du CRM sur un projet terminé et publiés
 * après relecture (CRM > Site web > Avis clients), avec l'accord du client. Le texte reste dans la langue du client.
 */
final class Testimonial
{
    private const COLUMNS = 'id, project_id, author_name, author_role, company_name, rating, body, locale';

    /** Avis publiés pour l'accueil. */
    public static function published(int $limit = 6): array
    {
        return Db::all(
            'SELECT ' . self::COLUMNS . ' FROM testimonials WHERE is_published = 1
             ORDER BY sort_order ASC, published_at DESC, id DESC LIMIT ' . max(1, min(24, $limit))
        );
    }

    /** Avis publié d'une réalisation. */
    public static function forProject(int $projectId): ?array
    {
        $rows = Db::all(
            'SELECT ' . self::COLUMNS . ' FROM testimonials WHERE is_published = 1 AND project_id = :id
             ORDER BY sort_order ASC, published_at DESC, id DESC LIMIT 1',
            ['id' => $projectId]
        );
        return $rows[0] ?? null;
    }
}
