<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        // Préférence d'affichage lue par le script (menu replié) : pas de chiffrement.
        $middleware->encryptCookies(except: [\App\Http\Controllers\Prefs\SidebarController::COOKIE]);
        $middleware->alias([
            'active' => \App\Http\Middleware\EnsureActive::class,
            '2fa' => \App\Http\Middleware\EnsureTwoFactor::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
        ]);
        // L'espace client (/portal) a ses propres écrans de connexion.
        $middleware->redirectGuestsTo(fn (\Illuminate\Http\Request $r) => $r->is('portal', 'portal/*') ? route('portal.login') : route('login'));
        $middleware->redirectUsersTo(fn (\Illuminate\Http\Request $r) => $r->is('portal', 'portal/*') ? route('portal.home') : route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
