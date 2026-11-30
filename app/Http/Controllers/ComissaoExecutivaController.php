<?php

namespace App\Http\Controllers;

use App\DataTables\ComissaoExecutiva\DelegadosDataTable;
use App\DataTables\ComissaoExecutiva\ReunioesDataTable;
use App\DataTables\ComissaoExecutiva\DocumentoRecebidoDataTable;
use App\DataTables\ComissaoExecutiva\Sinodais\ReunioesCEDataTable;
use App\Http\Requests\ComissaoExecutiva\EnviarDocumentoCeRequest;
use App\Http\Requests\ComissaoExecutiva\StoreDelegadoCeRequest;
use App\Http\Requests\ComissaoExecutiva\StoreReuniaoCeRequest;
use App\Http\Requests\ComissaoExecutiva\UpdateDelegadoCeRequest;
use App\Http\Requests\ComissaoExecutiva\UpdateReuniaoCeRequest;
use App\Models\ComissaoExecutiva\DelegadoComissaoExecutiva;
use App\Models\ComissaoExecutiva\Reuniao;
use App\Services\ComissaoExecutivaService;
use App\Services\LogErroService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ComissaoExecutivaController extends Controller
{
    public function index(ReunioesDataTable $dataTable)
    {
        try {
            return $dataTable->render('dashboard.comissao-executiva.index',[
                'isSinodal' => false
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->route('dashboard.home')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function create(): View
    {
        return view('dashboard.comissao-executiva.form');
    }

    public function edit(Reuniao $reuniao): View
    {
        return view('dashboard.comissao-executiva.form', [
            'reuniao' => $reuniao
        ]);
    }

    public function show(Reuniao $reuniao)
    {
        $documentosDataTable = new DocumentoRecebidoDataTable($reuniao->id);
        $delegadosDataTable = new DelegadosDataTable($reuniao->id);

        return $documentosDataTable->render('dashboard.comissao-executiva.show', [
            'reuniao' => $reuniao,
            'delegadosDataTable' => $delegadosDataTable->html()
        ]);
    }

    public function sincronizarInscritos(Reuniao $reuniao)
    {
        ComissaoExecutivaService::sincronizarInscritos($reuniao);
        return redirect()->back()->with([
            'mensagem' => [
                'status' => true,
                'texto' => 'Inscritos sincronizados com sucesso!'
            ]
        ]);
    }

    public function downloadDocumentos(Reuniao $reuniao): RedirectResponse
    {
        return $this->enfileirarZipCe($reuniao, 'documentos', 'documentos-ce.zip');
    }

    public function downloadCredenciais(Reuniao $reuniao): RedirectResponse
    {
        return $this->enfileirarZipCe($reuniao, 'credenciais', 'credenciais-ce.zip');
    }

    private function enfileirarZipCe(Reuniao $reuniao, string $tipo, string $nome): RedirectResponse
    {
        $token = \App\Services\Exports\AsyncExportService::reserve((int) auth()->id(), $nome);
        \App\Jobs\GerarZipCeJob::dispatch($reuniao->id, $tipo, $token);

        if (config('queue.default') === 'sync') {
            return redirect()->route('dashboard.exports.download', $token);
        }

        return redirect()->back()->with([
            'mensagem' => [
                'status' => true,
                'texto' => 'Exportação enfileirada. Baixe em: ' . route('dashboard.exports.download', $token),
            ],
        ]);
    }


    public function store(StoreReuniaoCeRequest $request): RedirectResponse
    {
        try {
            ComissaoExecutivaService::store($request->validated());
            return redirect()->route('dashboard.comissao-executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Reunião criada com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }


    public function update(UpdateReuniaoCeRequest $request, Reuniao $reuniao): RedirectResponse
    {
        try {
            ComissaoExecutivaService::update($request->validated(), $reuniao);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Dados atualizados com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }


    public function delete(Reuniao $reuniao): RedirectResponse
    {
        try {
            ComissaoExecutivaService::delete($reuniao);
            return redirect()->route('dashboard.comissao-executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Reunião removida com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }
    public function encerrar(Reuniao $reuniao): RedirectResponse
    {
        try {
            ComissaoExecutivaService::encerrar($reuniao);
            return redirect()->route('dashboard.comissao-executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Reunião removida com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function sinodal()
    {
        $dataTable = new ReunioesCEDataTable();
        $reuniao = ComissaoExecutivaService::getReuniaoAberta();

        return $dataTable->render('dashboard.comissao-executiva.index', [
            'reuniao' => $reuniao,
            'isSinodal' => true,
            'tipos' => ["" => "Selecione um tipo"] + ComissaoExecutivaService::getTiposDocumentos()
        ]);
    }


    public function enviarDocumento(EnviarDocumentoCeRequest $request): RedirectResponse
    {
        try {
            ComissaoExecutivaService::salvarDocumento($request->validated());
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Documento Salvo com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function removerDocumento(string $documento): RedirectResponse
    {
        try {
            ComissaoExecutivaService::removerDocumento($documento);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Documento Removido com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function confirmarDocumento(string $documento): RedirectResponse
    {
        try {
            ComissaoExecutivaService::confirmarDocumento($documento);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Alteração de Recebimento realizado!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function delegadosDataTable(string $reuniao)
    {
        $delegadosDataTable = new DelegadosDataTable($reuniao);
        return $delegadosDataTable->render('dashboard.comissao-executiva.show');
    }

    public function showSinodal(string $reuniao)
    {
        $dataTable = new DocumentoRecebidoDataTable($reuniao);
        return $dataTable->render('dashboard.comissao-executiva.show-sinodal', [
            'delegado' => ComissaoExecutivaService::getDelegado(),
            'suplente' => ComissaoExecutivaService::getDelegadoSuplente(),
            'reuniao' => ComissaoExecutivaService::getReuniaoAberta(),
            'documentosAutomaticos' => ComissaoExecutivaService::getDocumentosAutomaticosEntregues($reuniao)
        ]);
    }

    public function storeDelegado(StoreDelegadoCeRequest $request): RedirectResponse
    {
        try {
            ComissaoExecutivaService::storeDelegado($request->validated());
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado cadastrado com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ])
            ->withInput();
        }
    }

    public function updateDelegado(UpdateDelegadoCeRequest $request, DelegadoComissaoExecutiva $delegado): RedirectResponse
    {
        try {
            ComissaoExecutivaService::updateDelegado($request->validated(), $delegado);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado atualizado com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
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
