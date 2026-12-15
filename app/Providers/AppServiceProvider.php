<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // En production (derrière le proxy d'alwaysdata), toutes les URL générées
        // (asset(), route()) sont en HTTPS : évite le contenu mixte bloqué par le navigateur.
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }
    }
}
