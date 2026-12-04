<?php

use App\Http\Controllers\ComissaoExecutivaController;
use App\Http\Controllers\Congresso\CongressoNacionalController;
use App\Http\Controllers\DelegadoComissaoExecutivaController;
use Illuminate\Support\Facades\Route;

//COMISSAO EXECUTIVA
Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(['modulo' => 'comissao-executiva'], function () {
            Route::resource('comissao-executiva', ComissaoExecutivaController::class)
                ->names('comissao-executiva')
                ->parameter('comissao-executiva', 'reuniao')
                ->except(['destroy']);

            Route::post('comissao-executiva/{reuniao}/sincronizar-inscritos', [ComissaoExecutivaController::class, 'sincronizarInscritos'])
                ->name('comissao-executiva.sincronizar-inscritos');
            Route::get('comissao-executiva/{reuniao}/download-documentos', [ComissaoExecutivaController::class, 'downloadDocumentos'])
                ->name('comissao-executiva.download-documentos');
            Route::get('comissao-executiva/{reuniao}/download-credenciais', [ComissaoExecutivaController::class, 'downloadCredenciais'])
                ->name('comissao-executiva.download-credenciais');
            Route::delete('comissao-executiva/{reuniao}/delete', [ComissaoExecutivaController::class, 'delete'])
                ->name('comissao-executiva.delete');
            Route::post('comissao-executiva/{reuniao}/encerrar', [ComissaoExecutivaController::class, 'encerrar'])
                ->name('comissao-executiva.encerrar');
            Route::get('comissao-executiva-delegados-datatable/{reuniao}', [ComissaoExecutivaController::class, 'delegadosDatatable'])
                ->name('comissao-executiva.delegados-datatable');

            Route::post('comissao-executiva/{documento}/confirmar', [ComissaoExecutivaController::class, 'confirmarDocumento'])
                ->name('comissao-executiva.confirmar');
            Route::get('comissao-executiva/delegado/{delegado}/edit', [DelegadoComissaoExecutivaController::class, 'edit'])
                ->name('comissao-executiva.delegado.edit');
            Route::put('comissao-executiva/delegado/{delegado}/update', [DelegadoComissaoExecutivaController::class, 'update'])
                ->name('comissao-executiva.delegado.update');
        });
    }
);

//COMISSAO EXECUTIVA - ACESSO SINODAL
Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {

        Route::group(
            ['modulo' => 'ce-sinodal'],
            function () {
                Route::get('ce/sinodal', [ComissaoExecutivaController::class, 'sinodal'])
                    ->name('ce-sinodal.index');
                Route::get('ce/sinodal/{reuniao}/abrir', [ComissaoExecutivaController::class, 'showSinodal'])
                    ->name('ce-sinodal.show');
                Route::post('ce/enviar-documentos', [ComissaoExecutivaController::class, 'enviarDocumento'])
                    ->name('ce-sinodal.enviar-documento');
                Route::delete('ce/remover-documentos/{documento}', [ComissaoExecutivaController::class, 'removerDocumento'])
                    ->name('ce-sinodal.remover-documento');
                // Rotas para Delegados
                Route::post('ce/sinodal/delegado', [ComissaoExecutivaController::class, 'storeDelegado'])
                    ->name('ce-sinodal.delegado.store');
                Route::put('ce/sinodal/delegado/{delegado}', [ComissaoExecutivaController::class, 'updateDelegado'])
                    ->name('ce-sinodal.delegado.update');
            }
        );
    }
);

//CONGRESSO NACIONAL
Route::group(
    [
        'middleware' => ['auth', 'auth-sistema'],
        'prefix' => 'dashboard',
        'as' => 'dashboard.'
    ],
    function () {
        Route::group(['modulo' => 'congresso-nacional'], function () {
            Route::get('congresso-nacional/federacao', [CongressoNacionalController::class, 'indexFederacao'])
                ->name('cn.federacao.index');
            Route::get('congresso-nacional/federacao/delegado/create', [CongressoNacionalController::class, 'createFederacao'])
                ->name('cn.federacao.delegado.create');
            Route::get('congresso-nacional/federacao/delegado/{delegado}/edit', [CongressoNacionalController::class, 'editFederacao'])
                ->name('cn.federacao.delegado.edit');
            Route::post('congresso-nacional/federacao/delegado', [CongressoNacionalController::class, 'storeDelegadoFederacao'])
                ->name('cn.federacao.delegado.store');
            Route::put('congresso-nacional/federacao/delegado/{delegado}', [CongressoNacionalController::class, 'updateDelegadoFederacao'])
                ->name('cn.federacao.delegado.update');
            Route::delete('congresso-nacional/federacao/delegado/{delegado}/delete', [CongressoNacionalController::class, 'deleteFederacao'])
                ->name('cn.federacao.delegado.delete');

            Route::get('congresso-nacional/sinodal', [CongressoNacionalController::class, 'indexSinodal'])
                ->name('cn.sinodal.index');
            Route::get('congresso-nacional/sinodal/delegado/create', [CongressoNacionalController::class, 'createSinodal'])
                ->name('cn.sinodal.delegado.create');
            Route::get('congresso-nacional/sinodal/delegado/{delegado}/edit', [CongressoNacionalController::class, 'editSinodal'])
                ->name('cn.sinodal.delegado.edit');
            Route::post('congresso-nacional/sinodal/delegado', [CongressoNacionalController::class, 'storeDelegadoSinodal'])
                ->name('cn.sinodal.delegado.store');
            Route::put('congresso-nacional/sinodal/delegado/{delegado}', [CongressoNacionalController::class, 'updateDelegadoSinodal'])
                ->name('cn.sinodal.delegado.update');
            Route::delete('congresso-nacional/sinodal/delegado/{delegado}/delete', [CongressoNacionalController::class, 'deleteSinodal'])
                ->name('cn.sinodal.delegado.delete');

            // Rotas para Documentos (apenas sinodal)
            Route::post('congresso-nacional/sinodal/documento', [CongressoNacionalController::class, 'storeDocumentoSinodal'])
                ->name('cn.sinodal.documento.store');
            Route::delete('congresso-nacional/sinodal/documento/{documento}/delete', [CongressoNacionalController::class, 'deleteDocumentoSinodal'])
                ->name('cn.sinodal.documento.delete');

            Route::get('congresso-nacional/executiva', [CongressoNacionalController::class, 'indexExecutiva'])
                ->name('cn.executiva.index');
            Route::get('congresso-nacional/executiva/exportar-delegados-csv', [CongressoNacionalController::class, 'exportDelegadosCsv'])
                ->name('cn.executiva.exportar-delegados-csv');
            Route::post('congresso-nacional/executiva/reuniao', [CongressoNacionalController::class, 'storeReuniao'])
                ->name('cn.executiva.reuniao.store');
            Route::post('congresso-nacional/executiva/sincronizar-inscritos', [CongressoNacionalController::class, 'sincronizarInscritos'])
                ->name('cn.executiva.sincronizar-inscritos');
            Route::put('congresso-nacional/executiva/{delegado}', [CongressoNacionalController::class, 'updateStatusDelegado'])
                ->name('cn.executiva.delegado.update');
            Route::put('congresso-nacional/executiva/{documento}/documento', [CongressoNacionalController::class, 'updateStatusDocumento'])
                ->name('cn.executiva.documento.update');
            Route::delete('congresso-nacional/executiva/{documento}/documento/delete', [CongressoNacionalController::class, 'deleteDocumento'])
                ->name('cn.executiva.documento.delete');
                
            Route::get('congresso-nacional/executiva/delegado/{delegado}/exportar-diretoria', [CongressoNacionalController::class, 'exportDiretoria'])
                ->name('cn.executiva.delegado.exportar-diretoria');
            Route::get('congresso-nacional/executiva/delegado/{delegado}/exportar-relatorio-estatistico', [CongressoNacionalController::class, 'exportRelatorioEstatistico'])
                ->name('cn.executiva.delegado.exportar-relatorio-estatistico');
            Route::post('congresso-nacional/executiva/sincronizar-documentos-instancias', [CongressoNacionalController::class, 'sincronizarDocumentosInstancias'])
                ->name('cn.executiva.sincronizar-documentos-instancias');
            Route::get('congresso-nacional/executiva/exportar-documentos-instancias-csv', [CongressoNacionalController::class, 'exportDocumentosInstanciasCsv'])
                ->name('cn.executiva.exportar-documentos-instancias-csv');
            Route::get('congresso-nacional/executiva/exportar-arquivos-reuniao', [CongressoNacionalController::class, 'indexExportarArquivosReuniao'])
                ->name('cn.executiva.exportar-arquivos-reuniao');
            Route::get('congresso-nacional/executiva/exportar-arquivos-reuniao-zip/{regiao}', [CongressoNacionalController::class, 'exportArquivosReuniaoZip'])
                ->name('cn.executiva.exportar-arquivos-reuniao-zip');
            Route::put('congresso-nacional/executiva/documento-instancia/{documento_instancia}', [CongressoNacionalController::class, 'updateDocumentoInstancia'])
                ->name('cn.executiva.documento-instancia.update');
        });
    }
);
