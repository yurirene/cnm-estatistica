<?php

use App\Http\Controllers\ColetorDadosController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DigestoController;
use App\Http\Controllers\AdoteMissionarioController;
use App\Http\Controllers\HelpdeskController;
use App\Http\Controllers\ArquivoController;
use App\Http\Controllers\GmailController;
use App\Http\Controllers\MeetController;
use App\Http\Controllers\AuxilioPmfController;
use App\Http\Controllers\ResolucaoController;
use App\Http\Controllers\TarefaController;
use App\Http\Controllers\TutorialController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('/home', [DashboardController::class, 'index'])
        ->name('home');
    Route::post('/trocar-senha', [DashboardController::class, 'trocarSenha'])
        ->name('trocar-senha');
});

// COLETOR DE DADOS
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'coletor-dados'], function () {
        Route::get('/coletor-dados', [ColetorDadosController::class, 'index'])
            ->name('coletor-dados.index');
        Route::post('/coletor-dados', [ColetorDadosController::class, 'store'])
            ->name('coletor-dados.store');
        Route::delete('/coletor-dados/delete/{id}', [ColetorDadosController::class, 'delete'])
            ->name('coletor-dados.delete');
        Route::post('/coletor-dados/restaurar/{local}', [ColetorDadosController::class, 'restaurar'])
            ->name('coletor-dados.restaurar');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'auxilio-pmf'], function () {
        Route::get('/auxilio-pmf', [AuxilioPmfController::class, 'index'])
            ->name('auxilio-pmf.index');
        Route::get('/auxilio-pmf/create', [AuxilioPmfController::class, 'create'])
            ->name('auxilio-pmf.create');
        Route::get('/auxilio-pmf/propostas-datatable', [AuxilioPmfController::class, 'propostasDatatable'])
            ->name('auxilio-pmf.propostas-datatable');
        Route::post('/auxilio-pmf', [AuxilioPmfController::class, 'store'])
            ->name('auxilio-pmf.store');
        Route::get('/auxilio-pmf/{edital}/edit', [AuxilioPmfController::class, 'edit'])
            ->name('auxilio-pmf.edit');
        Route::put('/auxilio-pmf/{edital}', [AuxilioPmfController::class, 'update'])
            ->name('auxilio-pmf.update');
        Route::post('/auxilio-pmf/{edital}/encerrar', [AuxilioPmfController::class, 'encerrar'])
            ->name('auxilio-pmf.encerrar');
        Route::post('/auxilio-pmf/{edital}/proposta', [AuxilioPmfController::class, 'storeProposta'])
            ->name('auxilio-pmf.proposta.store');
        Route::delete('/auxilio-pmf/proposta/{proposta}', [AuxilioPmfController::class, 'destroyProposta'])
            ->name('auxilio-pmf.proposta.destroy');
        Route::post('/auxilio-pmf/proposta/{proposta}/relatorio', [AuxilioPmfController::class, 'storeRelatorio'])
            ->name('auxilio-pmf.relatorio.store');
        Route::delete('/auxilio-pmf/proposta/{proposta}/relatorio', [AuxilioPmfController::class, 'destroyRelatorio'])
            ->name('auxilio-pmf.relatorio.destroy');
        Route::post('/auxilio-pmf/proposta/{proposta}/aprovar', [AuxilioPmfController::class, 'aprovar'])
            ->name('auxilio-pmf.proposta.aprovar');
        Route::post('/auxilio-pmf/proposta/{proposta}/rejeitar', [AuxilioPmfController::class, 'rejeitar'])
            ->name('auxilio-pmf.proposta.rejeitar');
    });
});

//SECRETARIA EXECUTIVA
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'digestos'], function () {
        Route::resource('digestos', DigestoController::class)
            ->parameters(['digestos' => 'digesto'])
            ->names('digestos')->except('destroy');
        Route::delete('/digestos/{digesto}/delete', [DigestoController::class, 'delete'])
            ->name('digestos.delete');
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'adote-missionario'], function () {
        Route::get('/adote-missionario/escolher', [AdoteMissionarioController::class, 'escolher'])
            ->name('adote-missionario.escolher');
        Route::post('/adote-missionario/sincronizar-jmn', [AdoteMissionarioController::class, 'sincronizarJmn'])
            ->name('adote-missionario.sincronizar-jmn');
        Route::post('/adote-missionario/sincronizar-apmt', [AdoteMissionarioController::class, 'sincronizarApmt'])
            ->name('adote-missionario.sincronizar-apmt');
        Route::delete('/adote-missionario/remover-vinculos', [AdoteMissionarioController::class, 'removerVinculos'])
            ->name('adote-missionario.remover-vinculos');
        Route::post('/adote-missionario/{missionario}/adotar', [AdoteMissionarioController::class, 'adotar'])
            ->name('adote-missionario.adotar');
        Route::post('/adote-missionario/{missionario}/desfazer', [AdoteMissionarioController::class, 'desfazer'])
            ->name('adote-missionario.desfazer');
        Route::delete('/adote-missionario/{missionario}/delete', [AdoteMissionarioController::class, 'delete'])
            ->name('adote-missionario.delete');
        Route::resource('adote-missionario', AdoteMissionarioController::class)
            ->parameters(['adote-missionario' => 'missionario'])
            ->names('adote-missionario')
            ->except(['destroy', 'show']);
    });
});

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'tutoriais'], function () {
        Route::get('/tutoriais', [TutorialController::class, 'index'])
            ->name('tutoriais.index');
    });
});

//HELPDESK
Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::group(['modulo' => 'helpdesk'], function () {
        Route::resource('/helpdesk', HelpdeskController::class)
            ->names('helpdesk')
            ->except(['update', 'delete']);
    });
});

// SECRETARIA EXECUTIVA - RESOLUÇÕES
Route::group([
    'middleware' => ['auth', 'auth-sistema'],
    'prefix' => 'dashboard',
    'as' => 'dashboard.',
], function () {
    Route::group(['modulo' => 'secretaria-executiva'], function () {
        Route::get('/secretaria-executiva/resolucoes', [ResolucaoController::class, 'index'])
            ->name('secretaria-executiva.resolucoes.index');
        Route::post('/secretaria-executiva/resolucoes', [ResolucaoController::class, 'store'])
            ->name('secretaria-executiva.resolucoes.store');
        Route::put('/secretaria-executiva/resolucoes/{resolucao}', [ResolucaoController::class, 'update'])
            ->name('secretaria-executiva.resolucoes.update');
        Route::delete('/secretaria-executiva/resolucoes/{resolucao}/delete', [ResolucaoController::class, 'destroy'])
            ->name('secretaria-executiva.resolucoes.delete');
        Route::post('/secretaria-executiva/resolucoes/importar', [ResolucaoController::class, 'importar'])
            ->name('secretaria-executiva.resolucoes.importar');
        Route::get('/secretaria-executiva/resolucoes/modelo-importacao', [ResolucaoController::class, 'modeloImportacao'])
            ->name('secretaria-executiva.resolucoes.modelo-importacao');
        Route::get('/secretaria-executiva/responsaveis', [ResolucaoController::class, 'responsaveis'])
            ->name('secretaria-executiva.responsaveis');
        Route::put('/secretaria-executiva/perfil/telegram', [ResolucaoController::class, 'atualizarTelegram'])
            ->name('secretaria-executiva.telegram.update');
    });

    Route::group(['modulo' => 'tarefas'], function () {
        Route::get('/tarefas', [TarefaController::class, 'index'])
            ->name('tarefas.index');
        Route::post('/tarefas', [TarefaController::class, 'store'])
            ->name('tarefas.store');
        Route::put('/tarefas/{tarefa}', [TarefaController::class, 'update'])
            ->name('tarefas.update');
        Route::delete('/tarefas/{tarefa}/delete', [TarefaController::class, 'destroy'])
            ->name('tarefas.delete');
        Route::post('/tarefas/{tarefa}/encerrar', [TarefaController::class, 'encerrar'])
            ->name('tarefas.encerrar');
    });

    Route::group(['modulo' => 'arquivos'], function () {
        Route::get('/arquivos', [ArquivoController::class, 'index'])
            ->name('arquivos.index');
        Route::post('/arquivos/upload', [ArquivoController::class, 'upload'])
            ->name('arquivos.upload');
        Route::post('/arquivos/pasta', [ArquivoController::class, 'criarPasta'])
            ->name('arquivos.pasta');
        Route::get('/arquivos/download', [ArquivoController::class, 'download'])
            ->name('arquivos.download');
        Route::get('/arquivos/visualizar', [ArquivoController::class, 'visualizar'])
            ->name('arquivos.visualizar');
        Route::put('/arquivos/renomear', [ArquivoController::class, 'renomear'])
            ->name('arquivos.renomear');
        Route::post('/arquivos/excluir', [ArquivoController::class, 'excluir'])
            ->name('arquivos.excluir');
    });

    Route::group(['modulo' => 'gmail'], function () {
        Route::get('/gmail', [GmailController::class, 'index'])
            ->name('gmail.index');
        Route::get('/gmail/mensagens', [GmailController::class, 'mensagens'])
            ->name('gmail.mensagens');
        Route::get('/gmail/{mensagem}/anexos/{anexo}', [GmailController::class, 'anexo'])
            ->where('mensagem', '[A-Za-z0-9_-]+')
            ->where('anexo', '[0-9]+')
            ->name('gmail.anexo');
        Route::get('/gmail/{mensagem}', [GmailController::class, 'show'])
            ->where('mensagem', '[A-Za-z0-9_-]+')
            ->name('gmail.show');
    });

    Route::group(['modulo' => 'meet'], function () {
        Route::get('/meet', [MeetController::class, 'index'])
            ->name('meet.index');
        Route::post('/meet', [MeetController::class, 'store'])
            ->name('meet.store');
        Route::get('/meet/calendario', [MeetController::class, 'calendario'])
            ->name('meet.calendario');
    });
});
