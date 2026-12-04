<?php

use App\Http\Controllers\Apps\AppController;
use App\Http\Controllers\Apps\CategoriaController;
use App\Http\Controllers\Apps\EventoController;
use App\Http\Controllers\Apps\SiteController;
use App\Http\Controllers\Apps\TesourariaController;
use Illuminate\Support\Facades\Route;

//ACESSO APPS
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'acesso-apps'], function () {
        Route::get('/apps/liberar', [AppController::class, 'index'])
            ->name('apps.liberacao');
        Route::post('/apps/liberar', [AppController::class, 'liberar'])
            ->name('apps.liberar');
        Route::get('/apps/get-sinodal-apps/{id}', [AppController::class, 'getSinodalApps'])
            ->name('apps.get-sinodal-apps');
    });
});

// APPS
Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(['modulo' => 'sites'], function () {
            Route::get('/apps/sites', [SiteController::class, 'index'])
                ->name('apps.sites.index');
            Route::post('/apps/sites/{sinodal_id}/atualizar-config',[SiteController::class, 'atualizar'])
                ->name('apps.sites.atualizar-config');
            Route::post('/apps/sites/{sinodal_id}/adicionar-galeria',[SiteController::class, 'adicionarGaleria'])
                ->name('apps.sites.adicionar-galeria');
            Route::delete('/apps/sites/{sinodal_id}/remover-galeria/{id}',[SiteController::class, 'removerGaleria'])
                ->name('apps.sites.remover-galeria');
            Route::post(
                '/apps/sites/{sinodal_id}/atualizar-foto-diretoria',
                [SiteController::class, 'atualizarFotoDiretoria']
            )->name('apps.sites.atualizar-foto-diretoria');
            Route::post('/apps/sites/{sinodal_id}/nova-secretaria',[SiteController::class, 'novaSecretaria'])
                ->name('apps.sites.nova-secretaria');
            Route::delete(
                '/apps/sites/{sinodal_id}/remover-secretaria/{config}/{chave}',
                [SiteController::class, 'removerSecretaria']
            )->name('apps.sites.remover-secretaria');
            Route::post('/apps/sites/{sinodal_id}/status',[EventoController::class, 'status'])
                ->name('apps.sites.eventos.status');
            Route::get('/apps/sites/{sinodal_id}/update',[EventoController::class, 'update'])
                ->name('apps.sites.eventos.update');
            Route::put('/apps/sites/{evento_id}/atualizar-config-evento',[EventoController::class, 'atualizar'])
                ->name('apps.sites.atualizar-config-evento');
            Route::post('/apps/sites/{evento_id}/status-evento',[EventoController::class, 'status'])
                ->name('apps.sites.status-evento');
            Route::delete('/apps/sites/{evento_id}/limpar-config',[EventoController::class, 'limparConfig'])
                ->name('apps.sites.limpar-config');
            Route::post(
                '/apps/sites/{evento_id}/status-inscrito/{inscrito_id}',
                [EventoController::class, 'statusInscrito']
            )->name('apps.sites.status-inscrito');
            Route::delete(
                '/apps/sites/{evento_id}/remover-inscrito/{inscrito_id}',
                [EventoController::class, 'removerInscrito']
            )->name('apps.sites.remover-inscrito');
            Route::delete('/apps/sites/{evento_id}/limpar-lista',[EventoController::class, 'limparLista'])
                ->name('apps.sites.limpar-lista');
        });
    }
);

// APPS
Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(['modulo' => 'tesouraria'], function () {
            //TESOURARIA

            Route::resource('/apps/tesouraria', TesourariaController::class)
                ->names('apps.tesouraria')
                ->except(['destroy']);
            Route::delete('/apps/tesouraria/remover/{lancamento}',[TesourariaController::class, 'delete'])
                ->name('apps.tesouraria.delete');

            Route::resource('/apps/tesouraria/categoria', CategoriaController::class)
                ->names('apps.tesouraria.categoria')
                ->except(['destroy', 'index']);

            Route::delete('/apps/tesouraria/remover-categoria/{categoria}',[CategoriaController::class, 'delete'])
                ->name('apps.tesouraria.categoria.delete');

            Route::post('/apps/tesouraria/gerar-relatorio',[TesourariaController::class, 'gerarRelatorio'])
                ->name('apps.tesouraria.gerar-relatorio');
        });
    }
);
