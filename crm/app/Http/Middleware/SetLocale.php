<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue de l'interface : celle de l'utilisateur connecté, sinon celle choisie sur l'écran de connexion. */
class SetLocale
{
    public const LOCALES = ['fr' => 'Français', 'en' => 'English', 'ar' => 'العربية'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->session()->get('locale', config('app.locale'));
        app()->setLocale(array_key_exists($locale, self::LOCALES) ? $locale : 'fr');
        return $next($request);
    }
}
