<?php

namespace App\Http\Controllers\Congresso;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Congresso\StoreDelegadoCongressoRequest;
use App\Http\Requests\Congresso\StoreDocumentoSinodalRequest;
use App\Http\Requests\Congresso\StoreReuniaoCongressoRequest;
use App\Http\Requests\Congresso\UpdateDelegadoCongressoRequest;
use App\Http\Requests\Congresso\UpdateDocumentoInstanciaRequest;
use App\Http\Requests\Congresso\UpdateStatusDelegadoRequest;
use App\Http\Requests\Congresso\UpdateStatusDocumentoRequest;
use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\CongressoNacional\DocumentoRecebido;
use App\Models\CongressoNacionalDocumentosInstancias;
use App\Models\CongressoReuniao;
use App\Models\Regiao;
use App\Services\Congresso\DelegadoCongressoService;
use App\Services\Congresso\DocumentoCongressoService;
use App\Services\LogErroService;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class CongressoNacionalController extends Controller
{
    public function __construct(
        private readonly DelegadoCongressoService $delegados,
        private readonly DocumentoCongressoService $documentos
    ) {
    }

    public function indexSinodal()
    {
        try {
            $sinodal = UserService::getInstanciaUsuarioLogado();
            $reuniao = CongressoReuniao::aberta()->first();

            $queryDelegados = DelegadoCongressoNacional::where('sinodal_id', $sinodal->id)->whereNull('federacao_id');
            $queryDocumentos = DocumentoRecebido::where('sinodal_id', $sinodal->id);
            if ($reuniao) {
                $queryDelegados->where('reuniao_id', $reuniao->id);
                $queryDocumentos->where('reuniao_id', $reuniao->id);
            } else {
                $queryDelegados->whereNull('reuniao_id');
                $queryDocumentos->whereNull('reuniao_id');
            }

            $delegados = $queryDelegados->get();
            $totalDelegados = $delegados->count();
            $limiteAtingido = $totalDelegados >= 1;

            $documentos = $queryDocumentos->orderBy('created_at', 'desc')->get();

            return view('dashboard.congresso-nacional.sinodal.index', [
                'delegados' => $delegados,
                'documentos' => $documentos,
                'totalDelegados' => $totalDelegados,
                'limiteAtingido' => $limiteAtingido
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->route('dashboard.home')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function createSinodal()
    {
        try {
            if ($this->delegados->limiteAtingido(DelegadoCongressoService::ESCOPO_SINODAL)) {
                return redirect()->route('dashboard.cn.sinodal.index')->with([
                    'mensagem' => [
                        'status' => false,
                        'texto' => 'O limite máximo de 1 delegado por sinodal foi atingido!'
                    ]
                ]);
            }

            return view('dashboard.congresso-nacional.sinodal.delegado', [
                'delegado' => new DelegadoCongressoNacional()
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function editSinodal(string $delegado)
    {
        try {
            $delegado = DelegadoCongressoNacional::findOrFail($delegado);
            $this->delegados->assertOwnership($delegado, DelegadoCongressoService::ESCOPO_SINODAL);
            return view('dashboard.congresso-nacional.sinodal.delegado', [
                'delegado' => $delegado
            ]);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function indexFederacao()
    {
        try {
            $federacao = UserService::getInstanciaUsuarioLogado();
            $reuniao = CongressoReuniao::aberta()->first();

            $queryDelegados = DelegadoCongressoNacional::where('federacao_id', $federacao->id);
            $queryDocumentos = DocumentoRecebido::where('sinodal_id', $federacao->sinodal_id);
            if ($reuniao) {
                $queryDelegados->where('reuniao_id', $reuniao->id);
                $queryDocumentos->where('reuniao_id', $reuniao->id);
            } else {
                $queryDelegados->whereNull('reuniao_id');
                $queryDocumentos->whereNull('reuniao_id');
            }

            $delegados = $queryDelegados->get();
            $totalDelegados = $delegados->count();
            $limiteAtingido = $totalDelegados >= 6;

            $documentos = $queryDocumentos->orderBy('created_at', 'desc')->get();

            return view('dashboard.congresso-nacional.federacao.index', [
                'delegados' => $delegados,
                'documentos' => $documentos,
                'totalDelegados' => $totalDelegados,
                'limiteAtingido' => $limiteAtingido
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->route('dashboard.home')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function createFederacao()
    {
        try {
            if ($this->delegados->limiteAtingido(DelegadoCongressoService::ESCOPO_FEDERACAO)) {
                return redirect()->route('dashboard.cn.federacao.index')->with([
                    'mensagem' => [
                        'status' => false,
                        'texto' => 'O limite máximo de 6 delegados por federação foi atingido!'
                    ]
                ]);
            }

            return view('dashboard.congresso-nacional.federacao.delegado', [
                'delegado' => new DelegadoCongressoNacional()
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->route('dashboard.cn.federacao.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function editFederacao(string $delegado)
    {
        try {
            $delegado = DelegadoCongressoNacional::findOrFail($delegado);
            $this->delegados->assertOwnership($delegado, DelegadoCongressoService::ESCOPO_FEDERACAO);
            return view('dashboard.congresso-nacional.federacao.delegado', [
                'delegado' => $delegado
            ]);
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (\Throwable $th) {
            LogErroService::registrarExcecao($th);
            return redirect()->route('dashboard.cn.federacao.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    public function storeDelegadoFederacao(StoreDelegadoCongressoRequest $request): RedirectResponse
    {
        try {
            $this->delegados->criar(
                $request->validated(),
                $request->file('credencial_file'),
                DelegadoCongressoService::ESCOPO_FEDERACAO
            );

            return redirect()->route('dashboard.cn.federacao.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado cadastrado com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao cadastrar delegado!'
                ]
            ])->withInput();
        }
    }

    public function updateDelegadoFederacao(UpdateDelegadoCongressoRequest $request, DelegadoCongressoNacional $delegado): RedirectResponse
    {
        try {
            $this->delegados->atualizar(
                $delegado,
                $request->validated(),
                $request->file('credencial_file'),
                DelegadoCongressoService::ESCOPO_FEDERACAO
            );

            return redirect()->route('dashboard.cn.federacao.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado atualizado com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao atualizar delegado!'
                ]
            ])->withInput();
        }
    }

    public function deleteFederacao(string $delegado): RedirectResponse
    {
        try {
            $this->delegados->excluir($delegado, DelegadoCongressoService::ESCOPO_FEDERACAO);

            return redirect()->route('dashboard.cn.federacao.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado excluído com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao excluir delegado!'
                ]
            ]);
        }
    }

    public function storeDelegadoSinodal(StoreDelegadoCongressoRequest $request): RedirectResponse
    {
        try {
            $this->delegados->criar(
                $request->validated(),
                $request->file('credencial_file'),
                DelegadoCongressoService::ESCOPO_SINODAL
            );

            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado cadastrado com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao cadastrar delegado!'
                ]
            ])->withInput();
        }
    }

    public function updateDelegadoSinodal(UpdateDelegadoCongressoRequest $request, DelegadoCongressoNacional $delegado): RedirectResponse
    {
        try {
            $this->delegados->atualizar(
                $delegado,
                $request->validated(),
                $request->file('credencial_file'),
                DelegadoCongressoService::ESCOPO_SINODAL
            );

            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado atualizado com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao atualizar delegado!'
                ]
            ])->withInput();
        }
    }

    public function deleteSinodal(string $delegado): RedirectResponse
    {
        try {
            $this->delegados->excluir($delegado, DelegadoCongressoService::ESCOPO_SINODAL);

            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Delegado excluído com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao excluir delegado!'
                ]
            ]);
        }
    }

    public function storeDocumentoSinodal(StoreDocumentoSinodalRequest $request): RedirectResponse
    {
        try {
            $this->documentos->storeDocumentoSinodal($request->validated(), $request->file('arquivo'));

            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Documento enviado com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao enviar documento!'
                ]
            ])->withInput();
        }
    }

    public function deleteDocumentoSinodal(string $documento): RedirectResponse
    {
        try {
            $this->documentos->deleteDocumentoSinodal($documento);

            return redirect()->route('dashboard.cn.sinodal.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Documento excluído com sucesso!'
                ]
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao excluir documento!'
                ]
            ]);
        }
    }

    /**
     * Lista todos os delegados para o secretário executivo (da reunião aberta)
     */
    public function indexExecutiva()
    {
        try {
            $reuniao = CongressoReuniao::aberta()->first();

            $queryDelegados = DelegadoCongressoNacional::with(['federacao', 'sinodal']);
            $querySinodal = DelegadoCongressoNacional::with('sinodal')
                ->whereNotNull('sinodal_id')
                ->whereNull('federacao_id');
            $queryDocumentos = DocumentoRecebido::with('sinodal');

            if ($reuniao) {
                $queryDelegados->where('reuniao_id', $reuniao->id);
                $querySinodal->where('reuniao_id', $reuniao->id);
                $queryDocumentos->where('reuniao_id', $reuniao->id);
            } else {
                $queryDelegados->whereNull('reuniao_id');
                $querySinodal->whereNull('reuniao_id');
                $queryDocumentos->whereNull('reuniao_id');
            }

            $orderPrioridade = "CASE WHEN credencial = 0 AND pago = 1 THEN 0 WHEN credencial = 1 AND pago = 0 THEN 1 ELSE 2 END ASC, created_at desc";

            $delegadosFederacao = $queryDelegados
                ->whereNotNull('federacao_id')
                ->orderByRaw($orderPrioridade)
                ->get();

            $delegadosSinodal = $querySinodal
                ->orderByRaw($orderPrioridade)
                ->get();

            $documentos = $queryDocumentos
                ->orderBy('created_at', 'desc')
                ->get();

            $reuniaoId = $reuniao?->id;
            $documentosInstancias = CongressoNacionalDocumentosInstancias::with(['federacao', 'sinodal'])
                ->where('reuniao_id', $reuniaoId)
                ->orderByRaw('federacao_id IS NULL DESC')
                ->orderBy('sinodal_id')
                ->orderBy('federacao_id')
                ->get();

            $primeiroDelegadoPorInstancia = $this->getPrimeiroDelegadoPorInstancia($documentosInstancias, $reuniaoId);
            foreach ($documentosInstancias as $doc) {
                $chave = $doc->sinodal_id . '|' . ($doc->federacao_id ?? '');
                $doc->setRelation('primeiro_delegado', $primeiroDelegadoPorInstancia[$chave] ?? null);
            }

            $totalizador = app(\App\Services\Congresso\CongressoQuorumService::class)->getTotalizadorQuorum($reuniaoId);

            return view('dashboard.congresso-nacional.executiva.index', [
                'reuniao' => $reuniao,
                'delegadosFederacao' => $delegadosFederacao,
                'delegadosSinodal' => $delegadosSinodal,
                'documentos' => $documentos,
                'documentosInstancias' => $documentosInstancias,
                'totalizador' => $totalizador
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->route('dashboard.home')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Algo deu Errado!'
                ]
            ]);
        }
    }

    /**
     * Retorna um mapa [ chave => primeiro delegado ] por instância (sinodal_id|federacao_id),
     * onde o delegado é o primeiro registrado (menor id) para aquela instância na reunião.
     */
    private function getPrimeiroDelegadoPorInstancia($documentosInstancias, $reuniaoId): array
    {
        if ($documentosInstancias->isEmpty()) {
            return [];
        }

        $query = DelegadoCongressoNacional::query()->orderBy('id');
        if ($reuniaoId !== null) {
            $query->where('reuniao_id', $reuniaoId);
        } else {
            $query->whereNull('reuniao_id');
        }

        $sinodalIds = $documentosInstancias->pluck('sinodal_id')->unique()->filter()->values();
        $query->whereIn('sinodal_id', $sinodalIds);

        $delegados = $query->get();

        $map = [];
        foreach ($delegados as $d) {
            $chave = $d->sinodal_id . '|' . ($d->federacao_id ?? '');
            if (!isset($map[$chave])) {
                $map[$chave] = $d;
            }
        }

        return $map;
    }

    /**
     * Exporta todos os delegados (da reunião aberta ou sem reunião) para CSV.
     */
    public function exportDelegadosCsv(): StreamedResponse
    {
        return app(\App\Services\Congresso\CongressoCsvExporter::class)->exportDelegadosCsv();
    }

    /**
     * Cadastra uma nova reunião e fecha as demais (status = 0)
     */
    public function storeReuniao(StoreReuniaoCongressoRequest $request): RedirectResponse
    {
        try {
            $this->documentos->storeReuniao($request->validated()['nome']);

            return redirect()->route('dashboard.cn.executiva.index')->with([
                'mensagem' => [
                    'status' => true,
                    'texto' => 'Reunião cadastrada com sucesso!'
                ]
            ]);
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return redirect()->route('dashboard.cn.executiva.index')->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao cadastrar reunião!'
                ]
            ]);
        }
    }

    /**
     * Atualiza os campos pago e credencial de um delegado da federação
     */
    public function updateStatusDelegado(UpdateStatusDelegadoRequest $request, DelegadoCongressoNacional $delegado): JsonResponse
    {
        try {
            $dados = $request->validated();
            $this->delegados->atualizarStatus($delegado, $dados['tipo'], $request->boolean('valor'));

            return response()->json([
                'status' => true,
                'mensagem' => 'Status do delegado atualizado com sucesso!'
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return response()->json([
                'status' => false,
                'mensagem' => 'Erro ao atualizar status!'
            ], 500);
        }
    }

    public function updateStatusDocumento(UpdateStatusDocumentoRequest $request, DocumentoRecebido $documento): JsonResponse
    {
        try {
            $this->documentos->updateStatusDocumento($documento, $request->validated()['status']);

            return response()->json([
                'status' => true,
                'mensagem' => 'Status do documento atualizado com sucesso!'
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return response()->json([
                'status' => false,
                'mensagem' => 'Erro ao atualizar status do documento!'
            ], 500);
        }
    }

    /**
     * Sincroniza as instâncias (sinodais e federações) a partir dos delegados da reunião aberta
     * e cadastra/atualiza em congresso_nacional_documentos_instancias (unique: reuniao_id, sinodal_id, federacao_id).
     */
    public function sincronizarDocumentosInstancias(): RedirectResponse
    {
        return app(\App\Services\Congresso\CongressoSyncService::class)->sincronizarDocumentosInstancias();
    }

    /**
     * Atualiza um campo (diretoria, estatistico, planejamento, status) de um registro de documento instância.
     */
    public function updateDocumentoInstancia(UpdateDocumentoInstanciaRequest $request, CongressoNacionalDocumentosInstancias $documentoInstancia): JsonResponse
    {
        try {
            $dados = $request->validated();
            $this->documentos->updateDocumentoInstancia($documentoInstancia, $dados['campo'], $request->boolean('valor'));

            return response()->json([
                'status' => true,
                'mensagem' => 'Campo atualizado com sucesso!'
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return response()->json([
                'status' => false,
                'mensagem' => 'Erro ao atualizar.'
            ], 500);
        }
    }

    /**
     * Exporta a tabela de documentos das instâncias (reunião aberta) para CSV.
     */
    public function exportDocumentosInstanciasCsv(): StreamedResponse
    {
        return app(\App\Services\Congresso\CongressoCsvExporter::class)->exportDocumentosInstanciasCsv();
    }

    /**
     * Página com links para download do ZIP de arquivos da reunião, divididos por região.
     */
    public function indexExportarArquivosReuniao(): View|RedirectResponse
    {
        try {
            $reuniao = CongressoReuniao::aberta()->first();
            $reuniaoId = $reuniao?->id;

            $queryDelegados = DelegadoCongressoNacional::with(['federacao', 'sinodal'])
                ->whereNotNull('path_credencial');
            $queryDocumentos = DocumentoRecebido::with('sinodal');

            if ($reuniaoId) {
                $queryDelegados->where('reuniao_id', $reuniaoId);
                $queryDocumentos->where('reuniao_id', $reuniaoId);
            } else {
                $queryDelegados->whereNull('reuniao_id');
                $queryDocumentos->whereNull('reuniao_id');
            }

            $delegados = $queryDelegados->get();
            $documentos = $queryDocumentos->get();

            $regiaoIds = collect();
            foreach ($delegados as $d) {
                $rid = $d->federacao?->regiao_id ?? $d->sinodal?->regiao_id;
                if ($rid) {
                    $regiaoIds->push($rid);
                }
            }
            foreach ($documentos as $doc) {
                if ($doc->sinodal?->regiao_id) {
                    $regiaoIds->push($doc->sinodal->regiao_id);
                }
            }
            $regiaoIds = $regiaoIds->unique()->filter()->values();
            $regioes = Regiao::whereIn('id', $regiaoIds)->orderBy('nome')->get();

            return view('dashboard.congresso-nacional.executiva.exportar-arquivos-reuniao', [
                'reuniao' => $reuniao,
                'regioes' => $regioes,
            ]);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
            return redirect()->back()->with([
                'mensagem' => ['status' => false, 'texto' => 'Erro ao carregar página.']
            ]);
        }
    }

    /**
     * Exporta os arquivos da reunião de uma região em ZIP (credenciais e documentos recebidos).
     * Nomenclatura: credencial_{regiao}_{sigla_unidade}_{nome_delegado}.ext e doc_{regiao}_{sigla_unidade}_{titulo}.ext
     * (sem acentuação, snake_case).
     */
    public function exportArquivosReuniaoZip(Regiao $regiao): RedirectResponse
    {
        $slugRegiao = Str::slug($regiao->nome, '-');
        $nomeDownload = 'arquivos-reuniao-' . $slugRegiao . '-' . now()->format('Y-m-d') . '.zip';
        $token = \App\Services\Exports\AsyncExportService::reserve((int) auth()->id(), $nomeDownload);
        \App\Jobs\GerarZipCongressoJob::dispatch($regiao->id, $token);

        if (config('queue.default') === 'sync') {
            return redirect()->route('dashboard.exports.download', $token);
        }

        return redirect()->route('dashboard.cn.executiva.exportar-arquivos-reuniao')->with([
            'mensagem' => [
                'status' => true,
                'texto' => 'Exportação enfileirada. Baixe em: ' . route('dashboard.exports.download', $token),
            ],
        ]);
    }

    /**
     * Sincroniza os inscritos do Congresso Nacional com a API externa
     */
    public function sincronizarInscritos(): RedirectResponse
    {
        return app(\App\Services\Congresso\CongressoSyncService::class)->sincronizarInscritos();
    }

    /**
     * Exclui um documento
     */
    public function deleteDocumento(string $documento): JsonResponse
    {
        try {
            $this->documentos->deleteDocumento($documento);

            return response()->json([
                'status' => true,
                'mensagem' => 'Documento excluído com sucesso!'
            ]);
        } catch (HttpExceptionInterface | DomainException $e) {
            throw $e;
        } catch (\Throwable $th) {
            $this->registrarErro($th);
            return response()->json([
                'status' => false,
                'mensagem' => 'Erro ao excluir documento!'
            ], 500);
        }
    }

    /**
     * Exporta a diretoria (sinodal ou federação) em PDF conforme o tipo do usuário logado,
     * usando o template resources/templates/diretoria.html.
     */
    public function exportDiretoria(DelegadoCongressoNacional $delegado): Response|RedirectResponse
    {
        return app(\App\Services\Congresso\CongressoDiretoriaExporter::class)->export($delegado);
    }

    /**
     * Exporta o relatório estatístico do ano corrente em PDF usando o template
     * resources/templates/estatistico.html. Sinodal ou federação conforme o delegado.
     * Lança erro se não existir formulário estatístico do ano corrente.
     */
    public function exportRelatorioEstatistico(DelegadoCongressoNacional $delegado): Response|RedirectResponse
    {
        return app(\App\Services\Congresso\CongressoRelatorioEstatisticoExporter::class)->export($delegado);
    }

    private function registrarErro(\Throwable $th): void
    {
        LogErroService::registrarExcecao($th);
    }
}
