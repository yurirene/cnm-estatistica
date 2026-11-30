<?php

namespace App\Http\Controllers\Instancias;

use App\DataTables\Instancias\LocalDataTable;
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
            LocalService::store($request);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function show(Local $local)
    {
        return view('dashboard.locais.show', [
            'local' => $local,
        ]);
    }

    public function edit(Local $local)
    {
        return view('dashboard.locais.form', [
            'local' => $local,
        ]);
    }

    public function update(Local $local, UpdateLocalRequest $request): RedirectResponse
    {
        try {
            LocalService::update($local, $request);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function updateInfo(Local $local, UpdateLocalInfoRequest $request): RedirectResponse
    {
        try {
            LocalService::updateInfo($local, $request);

            return $this->successRedirect('dashboard.home');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }

    public function delete(Local $local): RedirectResponse
    {
        try {
            LocalService::delete($local);

            return $this->successRedirect('dashboard.locais.index');
        } catch (Throwable $th) {
            return $this->handleUnexpected($th);
        }
    }
}
