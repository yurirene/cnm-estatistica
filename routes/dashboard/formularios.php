<?php

use App\Http\Controllers\ComprovanteACIController;
use App\Http\Controllers\Formularios\FormularioComplementarFederacaoController;
use App\Http\Controllers\Formularios\FormularioComplementarSinodalController;
use App\Http\Controllers\Formularios\FormularioFederacaoController;
use App\Http\Controllers\Formularios\FormularioLocalController;
use App\Http\Controllers\Formularios\FormularioSinodalController;
use App\Http\Controllers\PesquisaController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'formularios-locais'], function () {
        Route::get('/formularios-locais', [FormularioLocalController::class, 'index'])
            ->name('formularios-locais.index');
        Route::post('/formularios-locais', [FormularioLocalController::class, 'store'])
            ->name('formularios-locais.store');
        Route::post('/formularios-locais-view', [FormularioLocalController::class, 'view'])
            ->name('formularios-locais.view');
        Route::get('/formularios-locais-export/{ano}', [FormularioLocalController::class, 'export'])
            ->name('formularios-locais.export');
        Route::get('/formularios-local-export/{local}', [FormularioLocalController::class, 'localExport'])
            ->name('formularios-local.export');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'formularios-sinodais'], function () {
        Route::get('/formularios-sinodais', [FormularioSinodalController::class, 'index'])
            ->name('formularios-sinodais.index');
        Route::post('/formularios-sinodais', [FormularioSinodalController::class, 'store'])
            ->name('formularios-sinodais.store');
        Route::post('/formularios-sinodais-view', [FormularioSinodalController::class, 'view'])
            ->name('formularios-sinodais.view');
        Route::post('/formularios-sinodais-resumo', [FormularioSinodalController::class, 'resumoTotalizador'])
            ->name('formularios-sinodais.resumo');
        Route::get('/formularios-sinodais-get-federacoes', [FormularioSinodalController::class, 'getFederacoes'])
            ->name('formularios-sinodais.get-federacoes');
        Route::get('/formularios-sinodais-export/{ano}', [FormularioSinodalController::class, 'export'])
            ->name('formularios-sinodais.export');
        Route::get('/formularios-sinodal-export/{sinodal}', [FormularioSinodalController::class, 'sinodalExport'])
            ->name('formularios-sinodal.export');
        Route::post('/formularios-sinodais-salvar', [FormularioSinodalController::class, 'salvarPreenchimento'])
            ->name('formularios-sinodais.apenas-salvar');
        Route::get('/formularios-sinodais-notificar-ce', [FormularioSinodalController::class, 'notificarCE'])
            ->name('formularios-sinodais.notificar-ce');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'formularios-federacoes'], function () {
        Route::get('/formularios-federacoes', [FormularioFederacaoController::class, 'index'])
            ->name('formularios-federacoes.index');
        Route::post('/formularios-federacoes', [FormularioFederacaoController::class, 'store'])
            ->name('formularios-federacoes.store');
        Route::post('/formularios-federacoes-view', [FormularioFederacaoController::class, 'view'])
            ->name('formularios-federacoes.view');
        Route::post('/formularios-federacoes-resumo', [FormularioFederacaoController::class, 'resumoTotalizador'])
            ->name('formularios-federacoes.resumo');
        Route::get('/formularios-federacoes-export/{ano}', [FormularioFederacaoController::class, 'export'])
            ->name('formularios-federacoes.export');
        Route::get(
            '/formularios-federacao-export/{federacao}',
            [FormularioFederacaoController::class, 'federacaoExport']
        )->name('formularios-federacao.export');
        Route::post('/formularios-federacoes-salvar', [FormularioFederacaoController::class, 'salvarPreenchimento'])
            ->name('formularios-federacoes.apenas-salvar');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'pesquisas'], function () {
        Route::resource('/pesquisas', PesquisaController::class)
            ->names('pesquisas');
        Route::get('/pesquisas/{pesquisa}/status', [PesquisaController::class, 'status'])
            ->name('pesquisas.status');
        Route::get('/pesquisas/{pesquisa}/respostas', [PesquisaController::class, 'respostas'])
            ->name('pesquisas.respostas');
        Route::post('/pesquisas-responder', [PesquisaController::class, 'responder'])
            ->name('pesquisas.responder');
        Route::get('/pesquisas/{pesquisa}/configuracoes', [PesquisaController::class, 'configuracoes'])
            ->name('pesquisas.configuracoes');
        Route::get('/pesquisas/{pesquisa}/relatorio', [PesquisaController::class, 'relatorio'])
            ->name('pesquisas.relatorio');
        Route::delete('/pesquisas/{pesquisa}/limpar-respostas', [PesquisaController::class, 'limparRespostas'])
            ->name('pesquisas.limpar-respostas');
        Route::put('/pesquisas-configuracoes/{pesquisa}/update', [PesquisaController::class, 'configuracoesUpdate'])
            ->name('pesquisas.configuracoes-update');
        Route::get('/pesquisas-configuracoes/{pesquisa}/export', [PesquisaController::class, 'exportExcel'])
            ->name('pesquisas.relatorio.excel');
        Route::get('/pesquisas-acompanhar/{pesquisa}', [PesquisaController::class, 'acompanhar'])
            ->name('pesquisas.acompanhar');
    });
});

Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(
            ['modulo' => 'formulario-complementar-sinodal'],
            function ()
            {
                Route::resource(
                    '/formulario-complementar-sinodal',
                    FormularioComplementarSinodalController::class
                )->names('formulario-complementar-sinodal');
                Route::get(
                    '/formulario-complementar-sinodal/{formulario}/configuracoes',
                    [FormularioComplementarSinodalController::class, 'configuracoes']
                )->name('formulario-complementar-sinodal.configuracoes');
                Route::get(
                    '/formulario-complementar-sinodal/{formulario}/relatorio',
                    [FormularioComplementarSinodalController::class, 'relatorio']
                )->name('formulario-complementar-sinodal.relatorio');
                Route::put(
                    '/formulario-complementar-sinodal-configuracoes/{formulario}/update',
                    [FormularioComplementarSinodalController::class, 'configuracoesUpdate']
                )->name('formulario-complementar-sinodal.configuracoes-update');
                Route::get(
                    '/formulario-complementar-sinodal-configuracoes/{formulario}/export',
                    [FormularioComplementarSinodalController::class, 'exportExcel']
                )->name('formulario-complementar-sinodal.relatorio.excel');
            }
        );
    }
);

Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(
            ['modulo' => 'formulario-complementar-federacao'],
            function ()
            {
                Route::get(
                    '/formulario-complementar-federacao',
                    [FormularioComplementarFederacaoController::class, 'index']
                )->name('formulario-complementar-federacao.index');
                Route::put(
                    '/formulario-complementar-federacao/{formulario}/update',
                    [FormularioComplementarFederacaoController::class, 'update']
                )->name('formulario-complementar-federacao.update');
                Route::get(
                    '/formulario-complementar-federacao/{formulario}/configuracoes',
                    [FormularioComplementarFederacaoController::class, 'configuracoes']
                )->name('formulario-complementar-federacao.configuracoes');
                Route::get(
                    '/formulario-complementar-federacao/{formulario}/relatorio',
                    [FormularioComplementarFederacaoController::class, 'relatorio']
                )->name('formulario-complementar-federacao.relatorio');
                Route::put(
                    '/formulario-complementar-federacao-configuracoes/{formulario}/update',
                    [FormularioComplementarFederacaoController::class, 'configuracoesUpdate']
                )->name('formulario-complementar-federacao.configuracoes-update');
                Route::get(
                    '/formulario-complementar-federacao-configuracoes/{formulario}/export',
                    [FormularioComplementarFederacaoController::class, 'exportExcel']
                )->name('formulario-complementar-federacao.relatorio.excel');
            }
        );
    }
);

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'comprovante-aci'], function () {
        Route::get('/comprovante-aci', [ComprovanteACIController::class, 'index'])
            ->name('comprovante-aci.index');
        Route::post('/comprovante-aci', [ComprovanteACIController::class, 'store'])
            ->name('comprovante-aci.store');
        Route::get('/comprovante-aci/{comprovante}/status', [ComprovanteACIController::class, 'status'])
            ->name('comprovante-aci.status');
        Route::get('/comprovante-aci/{comprovante}/meta-atingida', [ComprovanteACIController::class, 'metaAtingida'])
            ->name('comprovante-aci.meta-atingida');
    });
});
