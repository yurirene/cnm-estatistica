<?php

namespace App\Http\Controllers\Instancias;

use App\DataTables\Instancias\LocalDataTable;
use App\Http\Controllers\Concerns\AssertsInstanciaOwnership;
use App\Http\Controllers\Concerns\RespondsWithFlash;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocalRequest;
use App\Http\Requests\UpdateLocalInfoRequest;
use App\Http\Requests\UpdateLocalRequest;
use App\Models\Local;
use App\Services\Instancias\LocalService;
use Illuminate\Http\RedirectResponse;
use Throwable;

class LocalController extends Controller
{
    use AssertsInstanciaOwnership;
    use RespondsWithFlash;

    public function index(LocalDataTable $dataTable)
    {
        return $dataTable->render('dashboard.locais.index');
    }

    public function create()
    {
        return view('dashboard.locais.form');
    }

    public function store(StoreLocalRequest $request): RedirectResponse
    {
        try {
            $request->merge([
                'federacao_id' => $this->resolveFederacaoIdForLocal($request->input('federacao_id')),
            ]);
            LocalService::store($request);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function show(Local $local)
    {
        $this->assertCanManageLocal($local);

        return view('dashboard.locais.show', [
            'local' => $local,
        ]);
    }

    public function edit(Local $local)
    {
        $this->assertCanManageLocal($local);

        return view('dashboard.locais.form', [
            'local' => $local,
        ]);
    }

    public function update(Local $local, UpdateLocalRequest $request): RedirectResponse
    {
        $this->assertCanManageLocal($local);

        try {
            $request->merge([
                'federacao_id' => $this->resolveFederacaoIdForLocal($request->input('federacao_id')),
            ]);
            LocalService::update($local, $request);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function updateInfo(Local $local, UpdateLocalInfoRequest $request): RedirectResponse
    {
        $this->assertCanManageLocal($local);

        try {
            LocalService::updateInfo($local, $request);

            return $this->successRedirect('dashboard.home');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function delete(Local $local): RedirectResponse
    {
        $this->assertCanManageLocal($local);

        try {
            LocalService::delete($local);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }
}
