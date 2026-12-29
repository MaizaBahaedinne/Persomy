<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Double authentification : code exigé à chaque session si elle est activée ;
 * activation imposée pour les rôles sensibles (super admin, admin, finance).
 */
class EnsureTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user === null) {
            return $next($request);
        }
        if ($user->hasTwoFactorEnabled()) {
            if (!$request->session()->get('2fa.passed')) {
                return redirect()->guest(route('two-factor.challenge'));
            }
        } elseif ($user->requiresTwoFactor()) {
            return redirect()->route('two-factor.setup');
        }
        return $next($request);
    }
}
