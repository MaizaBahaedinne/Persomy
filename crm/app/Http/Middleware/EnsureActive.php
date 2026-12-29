<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Un compte désactivé pendant sa session (accès CRM ou compte du site) est déconnecté immédiatement. */
class EnsureActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user('web');
        if ($user instanceof \App\Models\User && !$user->canSignIn()) {
            Auth::logout();
            $request->session()->invalidate();
            return redirect()->route('login')->withErrors(['email' => __('crm.account_disabled')]);
        }
        return $next($request);
    }
}
