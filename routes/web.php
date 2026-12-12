<?php

use App\Http\Controllers\Apps\EventoController;
use App\Http\Controllers\Apps\SiteController;
use App\Http\Controllers\ColetorDadosController;
use App\Http\Controllers\GamificacaoAcompanhamentoController;
use App\Http\Controllers\DigestoController;
use App\Http\Controllers\Estatistica\EstatisticaController;
use App\Http\Controllers\Estatistica\PlanejamentoEstrategicoController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/


Auth::routes(['register' => false]);

// Crawlers costumam bater GET em /logout (rota só aceita POST). Evita 405 e ruído no Telegram.
Route::get('/logout', function () {
    return redirect()->route('login');
});

Route::get('/', [App\Http\Controllers\HomeController::class, 'index'])
    ->name('home');
Route::get('/digesto', [DigestoController::class, 'digesto'])
    ->name('digesto');
Route::get('/digesto/exportar', [DigestoController::class, 'exportar'])
    ->name('digesto.exportar');
Route::get('/digesto/exibir/{path}', [DigestoController::class, 'exibir'])
    ->name('digesto.exibir');
Route::get('/estatistica', [EstatisticaController::class, 'externo'])
    ->name('estatistica');
Route::get('/planejamento-estrategico', [PlanejamentoEstrategicoController::class, 'externo'])
    ->name('planejamento-estrategico');
Route::get('/planejamento-estrategico/dados', [PlanejamentoEstrategicoController::class, 'dados'])
    ->name('planejamento-estrategico.dados');
Route::get('/game-ump', [GamificacaoAcompanhamentoController::class, 'externo'])
    ->name('game-ump.acompanhamento');
Route::get('/game-ump/dados', [GamificacaoAcompanhamentoController::class, 'dados'])
    ->name('game-ump.acompanhamento.dados');
Route::get('/congresso', [App\Http\Controllers\HomeController::class, 'congresso'])
    ->name('congresso');

Route::middleware('throttle:coletor-dados')->group(function () {
    Route::get('/coletor-dados/acessar', [ColetorDadosController::class, 'login'])
        ->name('coletor-dados.login');
    Route::get('/coletor-dados', [ColetorDadosController::class, 'externo'])
        ->name('coletor-dados.externo');
    Route::post('/coletor-dados/responder/{id}', [ColetorDadosController::class, 'responder'])
        ->name('coletor-dados.responder');
});

Route::group(['prefix' => 'site'], function () {
    Route::get('/{sigla}', [SiteController::class, 'show'])
        ->name('meusite.index');
    Route::get('/{sigla}/evento', [EventoController::class, 'show'])
        ->name('meusite.evento');
    Route::post('/{sigla}/evento/inscricao', [EventoController::class, 'inscricao'])
        ->name('meusite.evento.inscricao');
});


Route::group(['prefix' => 'graficos'], function () {
    Route::post('/', [EstatisticaController::class, 'graficos'])
        ->name('graficos.index');
});

/*
|--------------------------------------------------------------------------
| Rotas do dashboard (autenticadas)
|--------------------------------------------------------------------------
| Divididas por domínio em routes/dashboard/*.php. A ordem dos arquivos
| preserva a ordem original de registro das rotas.
*/
require __DIR__ . '/dashboard/misc.php';
require __DIR__ . '/dashboard/usuarios.php';
require __DIR__ . '/dashboard/instancias.php';
require __DIR__ . '/dashboard/formularios.php';
require __DIR__ . '/dashboard/estatistica.php';
require __DIR__ . '/dashboard/sites.php';
require __DIR__ . '/dashboard/congresso.php';
