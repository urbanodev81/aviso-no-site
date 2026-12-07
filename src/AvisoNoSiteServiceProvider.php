<?php

namespace UrbanoDev\AvisoNoSite;

use Illuminate\Support\ServiceProvider;
use UrbanoDev\AvisoNoSite\Console\Gravar;

class AvisoNoSiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/aviso-no-site.php', 'aviso-no-site');
    }

    public function boot(): void
    {
        // Banco por tenant (stancl): desligue e publique em database/migrations/tenant.
        if (config('aviso-no-site.carregar_migrations')) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        }

        $this->publishes([__DIR__.'/../config/aviso-no-site.php' => config_path('aviso-no-site.php')], 'aviso-no-site-config');
        $this->publishesMigrations([__DIR__.'/../database/migrations' => database_path('migrations')], 'aviso-no-site-migrations');

        if ($this->app->runningInConsole()) {
            $this->commands([Gravar::class]);
        }
    }
}
