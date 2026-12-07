<?php

namespace UrbanoDev\AvisoNoSite;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use UrbanoDev\AvisoNoSite\Console\Gravar;
use UrbanoDev\AvisoNoSite\Http\ArquivoDoPainel;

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

        // Sites Blade (D2): o componente <x-aviso-no-site::painel> e os
        // arquivos do painel em JS puro, servidos da pasta do pacote.
        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'aviso-no-site');

        // Com `route:cache`, a rota já está no arquivo do cache.
        if (config('aviso-no-site.rota_dos_arquivos') && ! $this->app->routesAreCached()) {
            Route::get('/_aviso-no-site/{arquivo}', ArquivoDoPainel::class)
                ->where('arquivo', '[a-z0-9\-]+(?:/[a-z0-9\-]+)?\.(?:js|css|svg)')
                ->name('aviso-no-site.arquivo');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([Gravar::class]);
        }
    }
}
