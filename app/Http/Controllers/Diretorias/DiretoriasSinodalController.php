<?php

namespace App\Http\Controllers\Diretorias;

use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Models\Diretorias\DiretoriaSinodal;
use App\Services\ComissaoExecutivaService;
use App\Services\Instancias\DiretoriaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Illuminate\Support\Facades\Gate;
use Throwable;

class DiretoriasSinodalController extends Controller
{
    use RespondsWithFlash;

    public function index(): View
    {
        return view('dashboard.diretoria.index', [
            'tipo' => 'Sinodal',
            'cargos' => DiretoriaService::getCargos(DiretoriaService::TIPO_DIRETORIA_SINODAL),
            'diretoria' => DiretoriaService::getDiretoria(DiretoriaService::TIPO_DIRETORIA_SINODAL, auth()->user()->sinodal_id),
            'route' => 'dashboard.diretoria-sinodal.update',
            'secretarias' => DiretoriaService::getSecretarios(),
            'notificarCe' => ComissaoExecutivaService::deveNotificarDiretoria(),
        ]);
    }

    public function update(Request $request, DiretoriaSinodal $diretoria): RedirectResponse
    {
        $this->assertOwnership($diretoria);

        try {
            DiretoriaService::update($request->all(), $diretoria);
            return $this->successRedirect('dashboard.diretoria-sinodal.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th, 'Algo deu Errado!');
        }
    }

    public function notificarCe(): RedirectResponse
    {
        try {
            DiretoriaService::enviarNotificacaoCE(DiretoriaService::TIPO_DIRETORIA_SINODAL);
            
            return redirect()->route('dashboard.diretoria-sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Operação realizada com Sucesso!'
                ]
            ]);
        } catch (Throwable $th) {
            Log::error("erro ao notificar DIRETORIA SINODAL", [
                $th->getMessage(),
                $th->getFile(),
                $th->getLine()

            ]);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    private function assertOwnership(DiretoriaSinodal $diretoria): void
    {
        $user = auth()->user();

        abort_unless($user !== null, 403);

        if (Gate::allows('isAdmin')) {
            return;
        }

        abort_unless(
            $user->sinodal_id !== null && $diretoria->sinodal_id === $user->sinodal_id,
            403,
            'Você não tem permissão para alterar esta diretoria.'
        );
    }
}
