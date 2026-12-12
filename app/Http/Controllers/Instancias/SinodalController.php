<?php

namespace App\Http\Controllers\Instancias;

use App\DataTables\Instancias\SinodalDataTable;
use App\Http\Controllers\Concerns\AssertsInstanciaOwnership;
use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSinodalRequest;
use App\Http\Requests\UpdateSinodalInfoRequest;
use App\Http\Requests\UpdateSinodalRequest;
use App\Models\Regiao;
use App\Models\Sinodal;
use App\Services\Instancias\DiretoriaService;
use App\Services\Instancias\SinodalService;
use Illuminate\Http\RedirectResponse;
use Throwable;

class SinodalController extends Controller
{
    use AssertsInstanciaOwnership;
    use RespondsWithFlash;

    public function index(SinodalDataTable $dataTable)
    {
        return $dataTable->render('dashboard.sinodais.index');
    }

    public function create()
    {
        return view('dashboard.sinodais.form', [
            'regiao' => strtolower(auth()->user()->regiao->nome),
            'regioes' => Regiao::get()->pluck('nome', 'id')
        ]);
    }

    public function store(StoreSinodalRequest $request): RedirectResponse
    {
        try {
            SinodalService::store($request);

            return $this->successRedirect('dashboard.sinodais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function show(Sinodal $sinodal)
    {
        $this->assertCanManageSinodal($sinodal);

        return view('dashboard.sinodais.show', [
            'federacoes' => SinodalService::getInformacoesFederacoesShow($sinodal),
            'informacoes' => SinodalService::getInformacoesOrganizacao($sinodal),
            'sinodal' => $sinodal,
            'navegacaoSinodais' => SinodalService::navegacaoListaSinodais($sinodal->id),
            'diretoria' => DiretoriaService::getDiretoriaTabela($sinodal->id, DiretoriaService::TIPO_DIRETORIA_SINODAL)
        ]);
    }

    public function edit(Sinodal $sinodal)
    {
        $this->assertCanManageSinodal($sinodal);

        $estados = SinodalService::getEstados();
        return view('dashboard.sinodais.form', [
            'sinodal' => $sinodal,
            'estados' => $estados,
            'regiao' => auth()->user()->admin ? '' : strtolower(auth()->user()->regiao->nome),
            'regioes' => Regiao::get()->pluck('nome', 'id')
        ]);
    }

    public function update(Sinodal $sinodal, UpdateSinodalRequest $request): RedirectResponse
    {
        $this->assertCanManageSinodal($sinodal);

        try {
            SinodalService::update($sinodal, $request);

            return $this->successRedirect('dashboard.sinodais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function updateInfo(Sinodal $sinodal, UpdateSinodalInfoRequest $request): RedirectResponse
    {
        $this->assertCanManageSinodal($sinodal);

        try {
            SinodalService::updateInfo($sinodal, $request);

            return $this->successRedirect('dashboard.home');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function delete(Sinodal $sinodal): RedirectResponse
    {
        $this->assertCanManageSinodal($sinodal);

        try {
            SinodalService::delete($sinodal);

            return $this->successRedirect('dashboard.sinodais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }
}
