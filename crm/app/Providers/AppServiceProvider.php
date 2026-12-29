<?php

namespace App\Providers;

use App\Auth\SiteAdminUserProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Auth::provider('site-admins', fn ($app, array $config) => new SiteAdminUserProvider($app['hash'], $config['model']));

        // Le super admin a tous les droits, sans liste de permissions à maintenir.
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);
    }
}
