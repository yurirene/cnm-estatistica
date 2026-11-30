<?php

namespace App\Http\Controllers\Formularios;


use App\Services\LogErroService;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateFormularioComplementarRequest;
use App\Services\Formularios\FormularioComplementarService;
use Throwable;

class FormularioComplementarSinodalController extends Controller
{
    public function index()
    {
        $ano = request()->filled('ano') ? request()->get('ano') : date('Y');
        return view('dashboard.formulario-complementar.form', [
            'formulario' => FormularioComplementarService::getFormularioComplementar(
                auth()->user()->sinodal_id,
                FormularioComplementarService::TIPO_FORMULARIO_SINODAL,
                $ano
            ),
            'anos' => FormularioComplementarService::getAnosToSelect(),
            'route' => 'formulario-complementar-sinodal',
            'respostas' => FormularioComplementarService::getRespostas(
                auth()->user()->sinodal_id,
                FormularioComplementarService::TIPO_FORMULARIO_SINODAL,
                $ano
            )
        ]);
    }

    public function update(string $formulario, UpdateFormularioComplementarRequest $request)
    {
        try {
            FormularioComplementarService::update(
                $formulario,
                $request->validated(),
                FormularioComplementarService::TIPO_FORMULARIO_SINODAL
            );

            return redirect()->route('dashboard.formulario-complementar-sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Operação realizada com Sucesso!'
                ]
            ]);
        } catch (Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ])
            ->withInput();
        }
    }
}
