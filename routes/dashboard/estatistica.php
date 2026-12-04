<?php

use App\Http\Controllers\GamificacaoPainelController;
use App\Http\Controllers\DatatableAjaxController;
use App\Http\Controllers\DetalhamentoController;
use App\Http\Controllers\Estatistica\EstatisticaController;
use App\Http\Controllers\Estatistica\GamificacaoConfiguracaoController;
use App\Http\Controllers\Estatistica\GamificacaoEventoController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'game-ump-painel'], function () {
        Route::get('/game-ump/painel', [GamificacaoPainelController::class, 'index'])
            ->name('game-ump.painel');
    });
});

// PAINEL ESTATISTICA
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'secretaria-estatistica'], function () {
        Route::get('/estatistica', [EstatisticaController::class, 'index'])
            ->name('estatistica.index');
        Route::post('/estatistica/atualizarParametro', [EstatisticaController::class, 'atualizarParametro'])
            ->name('estatistica.atualizarParametro');
        Route::post('/estatistica/atualizarValorAciAno', [EstatisticaController::class, 'atualizarValorAciAno'])
            ->name('estatistica.atualizarValorAciAno');
        Route::post('/estatistica/exportarExcel', [EstatisticaController::class, 'exportarExcel'])
            ->name('estatistica.exportarExcel');
        Route::post('/estatistica/atualizar-ranking', [EstatisticaController::class, 'atualizarRanking'])
            ->name('estatistica.atualizar-ranking');
        Route::post('/estatistica/atualizar-tudo', [EstatisticaController::class, 'atualizarTodosOsDados'])
            ->name('estatistica.atualizar-tudo');
        Route::get('/game-ump', [GamificacaoConfiguracaoController::class, 'index'])
            ->name('game-ump.index');
        Route::post('/game-ump', [GamificacaoConfiguracaoController::class, 'update'])
            ->name('game-ump.update');
        Route::post('/game-ump/recalcular', [GamificacaoConfiguracaoController::class, 'recalcular'])
            ->name('game-ump.recalcular');
        Route::get('/game-ump/eventos', [GamificacaoEventoController::class, 'index'])
            ->name('game-ump.eventos.index');
        Route::post('/game-ump/eventos', [GamificacaoEventoController::class, 'store'])
            ->name('game-ump.eventos.store');
        Route::delete('/game-ump/eventos/{conquista}', [GamificacaoEventoController::class, 'destroy'])
            ->name('game-ump.eventos.destroy');
    });
});

// DATATABLES
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'datatables'], function () {
        Route::get(
            '/datatables/formularios-entregues/{instancia}/{id?}',
            [DatatableAjaxController::class, 'formulariosEntregues']
        )->name('datatables.formularios-entregues');
        Route::get(
            '/datatables/informacao-federacoes/{federacao}',
            [DatatableAjaxController::class, 'informacaoFederacao']
        )->name('datatables.informacao-federacoes');
        Route::get(
            '/datatables/pesquisas/{pesquisa}/sinodais',
            [DatatableAjaxController::class, 'acompanhamentoPesquisaSinodais']
        )->name('datatables.pesquisas.sinodais');
        Route::get(
            '/datatables/pesquisas/{pesquisa}/federacoes',
            [DatatableAjaxController::class, 'acompanhamentoPesquisaFederacoes']
        )->name('datatables.pesquisas.federacoes');
        Route::get(
            '/datatables/pesquisas/{pesquisa}/locais',
            [DatatableAjaxController::class, 'acompanhamentoPesquisaLocais']
        )->name('datatables.pesquisas.locais');
        Route::get(
            '/datatables/estatistica/formularios-sinodais',
            [DatatableAjaxController::class, 'estatisticaFormulariosSinodais']
        )->name('datatables.estatistica.formularios-sinodais');
        Route::get(
            '/datatables/estatistica/formularios-locais/{id}',
            [DatatableAjaxController::class, 'estatisticaFormulariosLocais']
        )->name('datatables.estatistica.formularios-locais');
    });
});

//DETALHAMENTO
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'detalhamento'], function () {
        Route::get('/detalhamento/{tipo}', [DetalhamentoController::class, 'index'])
            ->name('detalhamento.index');
    });
});
