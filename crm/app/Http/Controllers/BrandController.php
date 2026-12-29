<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Charte graphique : logos, couleurs et polices du site vitrine, en un seul endroit pour l'équipe.
 * Les valeurs reprennent la feuille de style du site (public/assets/css/app.css).
 */
class BrandController extends Controller
{
    /** Couleurs de la marque : clé de traduction => [hexadécimal, variable CSS du site]. */
    public const COLORS = [
        'primary' => [
            'brand' => ['#402371', '--brand'],
            'accent' => ['#5A2FD0', '--accent'],
            'violet' => ['#9D6BFF', '--violet'],
            'cyan' => ['#38E1FF', '--cyan'],
        ],
        'neutral' => [
            'night' => ['#05040B', '--bg (sombre)'],
            'heading' => ['#0D0A18', '--heading'],
            'text' => ['#2A2140', '--text'],
            'muted' => ['#5A4D70', '--muted'],
            'line' => ['#E6E1EF', '--line'],
            'soft' => ['#F6F4FB', '--bg-2'],
        ],
        'status' => [
            'ok' => ['#0A6B3D', '--ok'],
            'warn' => ['#7A5200', '--warn'],
            'err' => ['#B3261E', '--err'],
        ],
    ];

    public const GRADIENT = ['#7B45FF', '#2FC9F0'];

    /** Fichiers de logo proposés au téléchargement (nom public => clé de traduction). */
    public const LOGOS = [
        'logo.webp' => 'standard',
        'logo-light.webp' => 'light',
        'logo-square.webp' => 'square',
        'icon-512.png' => 'icon',
    ];

    public function __invoke(): View
    {
        $logos = [];
        foreach (self::LOGOS as $file => $key) {
            if ($path = BrandAssetController::path($file)) {
                [$w, $h] = getimagesize($path) ?: [null, null];
                $logos[] = ['file' => $file, 'key' => $key, 'url' => BrandAssetController::url($file), 'w' => $w, 'h' => $h, 'size' => filesize($path)];
            }
        }
        return view('brand.index', ['logos' => $logos, 'colors' => self::COLORS, 'gradient' => self::GRADIENT]);
    }
}
