<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::group(['middleware' => ['auth', 'auth-sistema'], 'prefix' => 'dashboard', 'as' => 'dashboard.'], function () {
    Route::get('/exports/{token}', [\App\Http\Controllers\ExportDownloadController::class, 'show'])
        ->name('exports.download');

    Route::group(['modulo' => 'usuarios'], function () {
        Route::resource('usuarios', UserController::class)
            ->names('usuarios');
        Route::post('/usuarios-senha-reset/{usuario}', [UserController::class, 'resetSenha'])
            ->name('usuarios.reset-senha');
        Route::post('/check-usuario', [UserController::class, 'checkUser'])
            ->name('usuarios.check-usuario');
    });
});
