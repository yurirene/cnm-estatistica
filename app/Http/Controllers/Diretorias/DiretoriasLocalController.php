<?php

namespace App\Http\Controllers\Diretorias;

use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Models\Diretorias\DiretoriaFederacao;
use App\Models\Diretorias\DiretoriaLocal;
use App\Services\Instancias\DiretoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;
use Throwable;

class DiretoriasLocalController extends Controller
{
    use RespondsWithFlash;

    public function index(): View
    {
        return view('dashboard.diretoria.index', [
            'tipo' => 'Local',
            'cargos' => DiretoriaService::getCargos(DiretoriaService::TIPO_DIRETORIA_LOCAL),
            'diretoria' => DiretoriaService::getDiretoria(DiretoriaService::TIPO_DIRETORIA_LOCAL, auth()->user()->local_id),
            'route' => 'dashboard.diretoria-local.update',
            'secretarias' => DiretoriaService::getSecretarios(),
        ]);
    }

    public function update(Request $request, DiretoriaLocal $diretoria): RedirectResponse
    {
        $this->assertOwnership($diretoria);

        try {
            DiretoriaService::update($request->all(), $diretoria);
            return $this->successRedirect('dashboard.diretoria-local.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th, 'Algo deu Errado!');
        }
    }

    private function assertOwnership(DiretoriaLocal $diretoria): void
    {
        $user = auth()->user();

        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin')) {
            return;
        }

        abort_unless(
            $user->local_id !== null && $diretoria->local_id === $user->local_id,
            403,
            'Você não tem permissão para alterar esta diretoria.'
        );
    }
}
