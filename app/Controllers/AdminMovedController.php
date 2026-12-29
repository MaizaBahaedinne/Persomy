<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Config;
use App\Core\Request;
use App\Core\Response;

/**
 * L'administration du site est intégrée au CRM (section « Site web »). Quand ADMIN_MOVED=true,
 * chaque adresse /admin… renvoie vers l'écran équivalent du CRM (CRM_URL, adresse fixe du fichier .env :
 * jamais issue de la requête, donc pas de redirection ouverte).
 */
final class AdminMovedController
{
    /** Préfixe de l'ancien /admin => chemin dans le CRM. */
    private const MAP = [
        'projects' => '/site/realisations',
        'categories' => '/site/project-categories',
        'blog-categories' => '/site/blog-categories',
        'blog' => '/site/blog',
        'services' => '/site/services',
        'certifications' => '/site/certifications',
        'pages' => '/site/pages',
        'settings' => '/site/settings',
        'messages' => '/site/messages',
        'account' => '/profile',
        'login' => '/login',
    ];

    public static function enabled(): bool
    {
        return (bool) Config::get('admin_moved') && self::base() !== '';
    }

    private static function base(): string
    {
        $url = (string) Config::get('crm_url', '');
        return preg_match('#^https?://[^\s/?\#]+#i', $url) ? rtrim($url, '/') : '';
    }

    public function __invoke(Request $request, array $params): Response
    {
        return new Response('', 301, ['Location' => self::base() . self::target((string) ($params['rest'] ?? '')), 'Cache-Control' => 'no-store']);
    }

    /** Chemin du CRM pour une adresse de l'ancien /admin (partie après « /admin/ »). */
    public static function target(string $rest): string
    {
        $parts = explode('/', trim($rest, '/'));
        $target = self::MAP[$parts[0]] ?? '/';
        // Un message précis garde son numéro.
        if ($parts[0] === 'messages' && isset($parts[1]) && ctype_digit($parts[1])) {
            $target .= '/' . $parts[1];
        }
        return $target;
    }
}
