<?php

namespace App\Http\Controllers\Instancias;

use App\DataTables\Instancias\FederacaoDataTable;
use App\Http\Controllers\Concerns\AssertsInstanciaOwnership;
use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreFederacaoRequest;
use App\Http\Requests\UpdateFederacaoInfoRequest;
use App\Http\Requests\UpdateFederacaoRequest;
use App\Models\Federacao;
use App\Services\Instancias\DiretoriaService;
use App\Services\Instancias\FederacaoService;
use Illuminate\Http\RedirectResponse;
use Throwable;

class FederacaoController extends Controller
{
    use AssertsInstanciaOwnership;
    use RespondsWithFlash;

    public function index(FederacaoDataTable $dataTable)
    {
        return $dataTable->render('dashboard.federacoes.index');
    }

    public function create()
    {
        $estados = FederacaoService::getEstados();
        $sinodais = FederacaoService::getSinodal();
        return view('dashboard.federacoes.form', [
            'estados' => $estados,
            'sinodais' => $sinodais
        ]);
    }

    public function store(StoreFederacaoRequest $request): RedirectResponse
    {
        try {
            $request->merge([
                'sinodal_id' => $this->resolveSinodalIdForFederacao($request->input('sinodal_id')),
            ]);
            FederacaoService::store($request);

            return $this->successRedirect('dashboard.federacoes.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function show(Federacao $federacao)
    {
        $this->assertCanManageFederacao($federacao);

        return view('dashboard.federacoes.show', [
            'umps' => FederacaoService::getInformacoesLocaisShow($federacao),
            'informacoes' => FederacaoService::getInformacoesFederacaoOrganizacao($federacao),
            'federacao' => $federacao,
            'navegacaoFederacoes' => FederacaoService::navegacaoListaFederacoes($federacao->id),
            'diretoria' => DiretoriaService::getDiretoriaTabela($federacao->id, DiretoriaService::TIPO_DIRETORIA_FEDERACAO)
        ]);
    }

    public function edit(Federacao $federacao)
    {
        $this->assertCanManageFederacao($federacao);

        $estados = FederacaoService::getEstados();
        $sinodais = FederacaoService::getSinodal();
        return view('dashboard.federacoes.form', [
            'federacao' => $federacao,
            'estados' => $estados,
            'sinodais' => $sinodais
        ]);
    }

    public function update(Federacao $federacao, UpdateFederacaoRequest $request): RedirectResponse
    {
        $this->assertCanManageFederacao($federacao);

        try {
            $request->merge([
                'sinodal_id' => $this->resolveSinodalIdForFederacao($request->input('sinodal_id')),
            ]);
            FederacaoService::update($federacao, $request);

            return $this->successRedirect('dashboard.federacoes.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function updateInfo(Federacao $federacao, UpdateFederacaoInfoRequest $request): RedirectResponse
    {
        $this->assertCanManageFederacao($federacao);

        try {
            FederacaoService::updateInfo($federacao, $request);

            return $this->successRedirect('dashboard.home');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function delete(Federacao $federacao): RedirectResponse
    {
        $this->assertCanManageFederacao($federacao);

        try {
            FederacaoService::delete($federacao);

            return $this->successRedirect('dashboard.federacoes.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }
}
