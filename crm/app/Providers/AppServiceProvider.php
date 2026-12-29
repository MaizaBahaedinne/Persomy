<?php

namespace App\Providers;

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
        // Le super admin a tous les droits, sans liste de permissions à maintenir.
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);
    }
}
