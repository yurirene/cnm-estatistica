<?php

namespace App\Http\Controllers;

use App\Http\Requests\TrocarSenhaRequest;
use App\Services\LogErroService;
use App\Services\MapaService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index()
    {
        $dataMapaBrazil = MapaService::getDefaultMap();
        return view('dashboard.index', [
            'dataMapaBrazil' => $dataMapaBrazil
        ]);
    }

    public function trocarSenha(TrocarSenhaRequest $request)
    {
        try {
            $request->user()->fill([
                'password' => Hash::make($request->validated()['nova_senha']),
                'must_change_password' => false,
            ])->save();

            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Operação realizada com Sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }
}
