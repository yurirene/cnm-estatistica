<?php

namespace App\Http\Controllers\Formularios;


use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateFormularioComplementarRequest;
use App\Services\Formularios\FormularioComplementarService;
use Throwable;

class FormularioComplementarSinodalController extends Controller
{
    use RespondsWithFlash;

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

            return $this->successRedirect('dashboard.formulario-complementar-sinodal.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th, 'Algo deu Errado!');
        }
    }
}
