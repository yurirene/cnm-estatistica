<?php

namespace App\Providers;

use App\Services\Gamificacao\GamificacaoConfiguracaoService;
use App\Services\LogErroService;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->singleton(GamificacaoConfiguracaoService::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // Log Viewer auth vive em AuthServiceProvider (ROLE_ADMINISTRADOR).

        try {
            app(GamificacaoConfiguracaoService::class)->aplicar();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
        }
    }
}
