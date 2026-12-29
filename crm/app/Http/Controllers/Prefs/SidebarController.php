<?php

namespace App\Http\Controllers\Prefs;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Menu latéral replié ou déplié (repli de secours sans JavaScript : le script fait la même chose côté navigateur).
 * Préférence propre à l'appareil, conservée dans un cookie lisible par le script (non chiffré, sans donnée sensible).
 */
class SidebarController extends Controller
{
    public const COOKIE = 'crm_sidebar';

    public function __invoke(Request $request): RedirectResponse
    {
        $collapsed = $request->cookie(self::COOKIE) !== 'collapsed';
        return back()->withCookie(cookie(self::COOKIE, $collapsed ? 'collapsed' : 'open', 60 * 24 * 365, '/', null, $request->isSecure(), false, false, 'lax'));
    }
}
