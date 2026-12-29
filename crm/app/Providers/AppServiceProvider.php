<?php

namespace App\Providers;

use App\Auth\SiteAdminUserProvider;
use Illuminate\Database\Eloquent\Relations\Relation;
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
        // Noms courts et stables en base pour les liaisons polymorphes (activités, événements).
        Relation::morphMap([
            'company' => \App\Models\Company::class,
            'contact' => \App\Models\Contact::class,
            'lead' => \App\Models\Lead::class,
        ]);

        Auth::provider('site-admins', fn ($app, array $config) => new SiteAdminUserProvider($app['hash'], $config['model']));

        // Le super admin a tous les droits, sans liste de permissions à maintenir.
        Gate::before(fn ($user) => $user->hasRole('super-admin') ? true : null);
    }
}
