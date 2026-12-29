<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Logos, icônes et polices de la marque, lus dans le dossier du site vitrine (une seule source : un nouveau
 * logo déposé sur le site apparaît aussi dans le CRM). Liste fermée de fichiers ; la CSP du CRM n'autorise
 * que ses propres polices, d'où ce relais plutôt qu'un lien vers le site.
 */
class BrandAssetController extends Controller
{
    /** Nom public => chemin sous public/assets du site. */
    public const FILES = [
        'logo.webp' => 'img/logo.webp',
        'logo-light.webp' => 'img/logo-light.webp',
        'logo-square.webp' => 'img/logo site web.webp',
        'icon-512.png' => 'img/icon-512.png',
        'icon-192.png' => 'img/icon-192.png',
        'favicon-32.png' => 'img/favicon-32.png',
        'apple-touch-icon.png' => 'img/apple-touch-icon.png',
        'og-default.png' => 'img/og-default.png',
        'unbounded-latin.woff2' => 'fonts/unbounded-latin.woff2',
        'geist-latin.woff2' => 'fonts/geist-latin.woff2',
        'geist-mono-latin.woff2' => 'fonts/geist-mono-latin.woff2',
        'plex-arabic-400.woff2' => 'fonts/plex-arabic-400.woff2',
        'plex-arabic-600.woff2' => 'fonts/plex-arabic-600.woff2',
        'plex-arabic-700.woff2' => 'fonts/plex-arabic-700.woff2',
        'fonts-license.txt' => 'fonts/LICENSE.txt',
    ];

    private const TYPES = ['webp' => 'image/webp', 'png' => 'image/png', 'woff2' => 'font/woff2', 'txt' => 'text/plain; charset=utf-8'];

    public function __invoke(Request $request, string $file): BinaryFileResponse
    {
        abort_unless(isset(self::FILES[$file]), 404);
        $path = self::path($file);
        abort_unless($path !== null, 404);
        $response = response()->file($path, ['Content-Type' => self::TYPES[pathinfo($file, PATHINFO_EXTENSION)]]);
        $response->setPublic()->setMaxAge($request->has('v') ? 31536000 : 3600)->setAutoEtag();
        if ($request->boolean('download')) {
            $response->setContentDisposition('attachment', 'persomy-' . $file);
        }
        return $response;
    }

    public static function path(string $file): ?string
    {
        $path = rtrim((string) config('app.site_public_path'), '/\\') . '/assets/' . (self::FILES[$file] ?? '');
        return isset(self::FILES[$file]) && is_file($path) ? $path : null;
    }

    /** URL versionnée (date de modification) : cache long, renouvelé quand le site change le fichier. */
    public static function url(string $file): ?string
    {
        $path = self::path($file);
        return $path ? route('brand.asset', ['file' => $file, 'v' => filemtime($path)]) : null;
    }
}
