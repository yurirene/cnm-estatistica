<?php

namespace App\Http\Controllers\Diretorias;

use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Models\Diretorias\DiretoriaFederacao;
use App\Services\Instancias\DiretoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;
use Throwable;

class DiretoriasFederacaoController extends Controller
{
    use RespondsWithFlash;

    public function index(): View
    {
        return view('dashboard.diretoria.index', [
            'tipo' => 'Federação',
            'cargos' => DiretoriaService::getCargos(DiretoriaService::TIPO_DIRETORIA_FEDERACAO),
            'diretoria' => DiretoriaService::getDiretoria(DiretoriaService::TIPO_DIRETORIA_FEDERACAO, auth()->user()->federacao_id),
            'route' => 'dashboard.diretoria-federacao.update',
            'secretarias' => DiretoriaService::getSecretarios(),
        ]);
    }

    public function update(Request $request, DiretoriaFederacao $diretoria): RedirectResponse
    {
        $this->assertOwnership($diretoria);

        try {
            DiretoriaService::update($request->all(), $diretoria);
            return $this->successRedirect('dashboard.diretoria-federacao.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th, 'Algo deu Errado!');
        }
    }

    private function assertOwnership(DiretoriaFederacao $diretoria): void
    {
        $user = auth()->user();

        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin')) {
            return;
        }

        abort_unless(
            $user->federacao_id !== null && $diretoria->federacao_id === $user->federacao_id,
            403,
            'Você não tem permissão para alterar esta diretoria.'
        );
    }
}
