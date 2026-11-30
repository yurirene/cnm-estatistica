<?php

use App\Http\Controllers\Diretorias\DiretoriasFederacaoController;
use App\Http\Controllers\TransferenciasController;
use App\Http\Controllers\Diretorias\DiretoriasLocalController;
use App\Http\Controllers\Diretorias\DiretoriasSinodalController;
use App\Http\Controllers\Instancias\FederacaoController;
use App\Http\Controllers\Instancias\LocalController;
use App\Http\Controllers\Instancias\SinodalController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'sinodais'], function () {
        Route::resource('sinodais', SinodalController::class)
            ->parameters(['sinodais' => 'sinodal'])
            ->except('destroy')
            ->names('sinodais');
        Route::delete('/sinodais/{sinodal}/delete', [SinodalController::class, 'delete'])
            ->name('sinodais.delete');
        Route::put('/sinodais/{sinodal}/update-info', [SinodalController::class, 'updateInfo'])
            ->name('sinodais.update-info');
        Route::get('/sinodais/get-ranking', [SinodalController::class, 'getRanking'])
            ->name('sinodais.get-ranking');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'federacoes'], function () {
        Route::resource('federacoes', FederacaoController::class)
            ->parameters(['federacoes' => 'federacao'])
            ->names('federacoes')->except('destroy');
        Route::delete('/federacoes/{federacao}/delete', [FederacaoController::class, 'delete'])
            ->name('federacoes.delete');
        Route::put('/federacoes/{federacao}/update-info', [FederacaoController::class, 'updateInfo'])
            ->name('federacoes.update-info');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'umps-locais'], function () {
        Route::resource('umps-locais', LocalController::class)
            ->parameters(['umps-locais' => 'local'])
            ->names('locais')->except('destroy');
        Route::delete('/umps-locais/{local}/delete', [LocalController::class, 'delete'])
            ->name('locais.delete');
        Route::put('/umps-locais/{local}/update-info', [LocalController::class, 'updateInfo'])
            ->name('locais.update-info');
    });
});

//DIRETORIA
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'diretoria-sinodal'], function () {
        Route::get('/diretoria-sinodal', [DiretoriasSinodalController::class, 'index'])->name('diretoria-sinodal.index');
        Route::put('/diretoria-sinodal/{diretoria}/update', [DiretoriasSinodalController::class, 'update'])->name('diretoria-sinodal.update');
        Route::get('/diretoria-sinodal/notificar-ce', [DiretoriasSinodalController::class, 'notificarCe'])->name('diretoria-sinodal.notificar-ce');
    });

    Route::group(['modulo' => 'diretoria-federacao'], function () {
        Route::get('/diretoria-federacao', [DiretoriasFederacaoController::class, 'index'])->name('diretoria-federacao.index');
        Route::put('/diretoria-federacao/{diretoria}/update', [DiretoriasFederacaoController::class, 'update'])->name('diretoria-federacao.update');
    });

    Route::group(['modulo' => 'diretoria-local'], function () {
        Route::get('/diretoria-local', [DiretoriasLocalController::class, 'index'])->name('diretoria-local.index');
        Route::put('/diretoria-local/{diretoria}/update', [DiretoriasLocalController::class, 'update'])->name('diretoria-local.update');
    });
});

//TRANSFERENCIAS
Route::group([
    'middleware' => ['auth', 'auth-sistema'],
    'prefix' => 'dashboard',
    'as' => 'dashboard.'
], function () {
    Route::group(['modulo' => 'transferencias'], function () {
        Route::get('/transferencias', [TransferenciasController::class, 'index'])
            ->name('transferencias.index');
        Route::post('/transferencias/transferir-federacao', [TransferenciasController::class, 'transferirFederacao'])
            ->name('transferencias.transferir-federacao');
        Route::post('/transferencias/transferir-ump', [TransferenciasController::class, 'transferirUmp'])
            ->name('transferencias.transferir-ump');
    });
});
