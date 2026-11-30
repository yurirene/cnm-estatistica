<?php

namespace App\Http\Controllers;


use App\Services\LogErroService;
use App\Models\ComissaoExecutiva\DelegadoComissaoExecutiva;
use App\Services\ComissaoExecutivaService;
use App\Http\Requests\ComissaoExecutiva\UpdateDelegadoExecutivaRequest;
use Illuminate\View\View;

class DelegadoComissaoExecutivaController extends Controller
{
    public function edit(string $delegado): View
    {
        $delegado = DelegadoComissaoExecutiva::findOrFail($delegado);

        return view('dashboard.comissao-executiva.delegado.index', [
            'delegado' => $delegado,
            'status' => DelegadoComissaoExecutiva::STATUS_LIST
        ]);
    }

    public function update(UpdateDelegadoExecutivaRequest $request, DelegadoComissaoExecutiva $delegado)
    {
        try {
            ComissaoExecutivaService::updateDelegadoExecutiva($request->validated(), $delegado);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado atualizado com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }
}
