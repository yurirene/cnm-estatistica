<?php

use App\Http\Controllers\Api\SicomController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware('api-token-sicom')->group(function () {
    Route::post('/sicom/login', [SicomController::class, 'login'])
        ->middleware('throttle:login');
    Route::get('/validar-token/{token}', [SicomController::class, 'validarToken']);
    Route::get('/is-sinodal/{token}', [SicomController::class, 'isSinodal']);
    Route::get('/federacoes/{sinodalId}', [SicomController::class, 'getFederacoes']);
    Route::get('/federacoes/{federacaoId}/umps-locais', [SicomController::class, 'getUmpsLocais']);
    Route::get('/relatorios/federacao/{federacaoId}/export', [SicomController::class, 'exportarRelatorioFederacao']);
    Route::get('/relatorios/local/{localId}/export', [SicomController::class, 'exportarRelatorioLocal']);
});

Route::middleware('api-token-executiva')->group(function () {
    Route::get('/executiva/sinodais', [SicomController::class, 'getSinodais']);
    Route::get('/congresso', [SicomController::class, 'getUnidades']);
    Route::get('/executiva/{reuniaoId}/delegados', [SicomController::class, 'getDelegadosExecutiva']);
    Route::get('/congresso-nacional/{reuniaoId}/delegados', [SicomController::class, 'getDelegadosCongressoNacional']);
});
