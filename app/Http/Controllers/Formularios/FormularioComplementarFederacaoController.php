<?php

namespace App\Http\Controllers\Formularios;


use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateFormularioComplementarRequest;
use App\Services\Formularios\FormularioComplementarService;
use Throwable;

class FormularioComplementarFederacaoController extends Controller
{
    use RespondsWithFlash;

    public function index()
    {
        $ano = request()->filled('ano') ? request()->get('ano') : date('Y');

        return view('dashboard.formulario-complementar.form', [
            'formulario' => FormularioComplementarService::getFormularioComplementar(
                auth()->user()->federacao_id,
                FormularioComplementarService::TIPO_FORMULARIO_FEDERACAO,
                $ano
            ),
            'anos' => FormularioComplementarService::getAnosToSelect(),
            'route' => 'formulario-complementar-federacao',
            'respostas' => FormularioComplementarService::getRespostas(
                auth()->user()->federacao_id,
                FormularioComplementarService::TIPO_FORMULARIO_FEDERACAO,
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
                FormularioComplementarService::TIPO_FORMULARIO_FEDERACAO
            );

            return $this->successRedirect('dashboard.formulario-complementar-federacao.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th, 'Algo deu Errado!');
        }
    }
}
