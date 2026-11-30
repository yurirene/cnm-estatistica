<?php

namespace App\Services;

use App\Models\Aviso;
use App\Models\Federacao;
use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\FormularioSinodal;
use App\Models\Local;
use App\Models\Pesquisas\Pesquisa;
use App\Models\ValorAciAno;
use App\Models\Sinodal;
use App\Services\Estatistica\EstatisticaService;
use App\Services\Instancias\DashboardExecutivoService;
use App\Services\Instancias\DiretoriaService;
use App\Services\Instancias\PresidenciaService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

class DatatableAjaxService
{
   public static function informacaoFederacao(Federacao $federacao)
   {
        try {
            if (!$federacao) {
                return datatables()::of([])->make();
            }
            $anoReferencia = EstatisticaService::getAnoReferencia();
            $informacoes = $federacao->locais->map(function($local) use ($anoReferencia) {
                $ultimoRelatorio = $local->relatorios->last();
                $totalSocios = !is_null($ultimoRelatorio)
                    ? $ultimoRelatorio->perfil['ativos'] + $ultimoRelatorio->perfil['cooperadores']
                    : 'Sem informação';
                $relatorioEntregue = (!is_null($ultimoRelatorio) && $ultimoRelatorio->ano_referencia == $anoReferencia)
                    ? 'Entregue'
                    : 'Pendente';
                $temDiretoria = $local->diretoria ? true : false;
                $attDiretoria = $temDiretoria ? $local->diretoria->updated_at->format('d/m/Y') : 'Sem diretoria';
                $usuario = $local->usuario;
                return [
                    'nome_ump' => $local->nome,
                    'nro_socios' => $totalSocios,
                    'status_relatorio' => $relatorioEntregue,
                    'diretoria' => [
                        'atualizacao' => $attDiretoria,
                        'dados' => $temDiretoria
                            ? DiretoriaService::getDiretoriaTabela(
                                $local->id, 
                                DiretoriaService::TIPO_DIRETORIA_LOCAL
                            )
                            : null
                    ],
                    'usuario_email' => $usuario->email,
                    'usuario_id' => $usuario->id,
                ];
            });
            return datatables()::of($informacoes)
                ->with([
                    'diretoria_federacao' => $federacao->diretoria
                        ? DiretoriaService::getDiretoriaTabela(
                            $federacao->id,
                            DiretoriaService::TIPO_DIRETORIA_FEDERACAO
                        )
                        : null
                ])
                ->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
   }

   public static function acompanhamentoPesquisaSinodais(Pesquisa $pesquisa)
   {
        try {
            if (!$pesquisa) {
                return datatables()::of([])->make();
            }
            $responderam = $pesquisa->respostas()
                ->whereHas('usuario.sinodais')
                ->get()
                ->pluck('usuario.sinodais')
                ->collapse()
                ->pluck('id');
            $nao_responderam = Sinodal::whereNotIn('id', $responderam)
                ->where('regiao_id', auth()->user()->regiao->id)
                ->get()
                ->map(function($item) {
                    return [
                        'nome' => $item->nome,
                        'sigla' => $item->sigla
                    ];
                });

            return datatables()::of($nao_responderam)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
   }


   public static function acompanhamentoPesquisaFederacoes(Pesquisa $pesquisa)
   {
        try {
            if (!$pesquisa) {
                return datatables()::of([])->make();
            }
            $responderam = $pesquisa->respostas()
                ->whereHas('usuario.federacoes')
                ->get()
                ->pluck('usuario.federacoes')
                ->collapse()
                ->pluck('id');
            $nao_responderam = Federacao::whereNotIn('id', $responderam)
                ->where('regiao_id', auth()->user()->regiao->id)
                ->get()
                ->map(function($item) {
                    return [
                        'nome' => $item->nome,
                        'sigla' => $item->sigla ?? '-',
                        'sinodal' => $item->sinodal->sigla
                    ];
                });

            return datatables()::of($nao_responderam)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
   }

   public static function acompanhamentoPesquisaLocais(Pesquisa $pesquisa)
   {
        try {
            if (!$pesquisa) {
                return datatables()::of([])->make();
            }
            $responderam = $pesquisa->respostas()
                ->whereHas('usuario.locais')
                ->get()
                ->pluck('usuario.locais')
                ->collapse()
                ->pluck('id');
            $nao_responderam = Local::whereNotIn('id', $responderam)
                ->where('regiao_id', auth()->user()->regiao->id)
                ->get()
                ->map(function($item) {
                    return [
                        'nome' => $item->nome,
                        'federacao' => $item->federacao->sigla,
                        'sinodal' => $item->sinodal->sigla
                    ];
                });


            return datatables()::of($nao_responderam)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
   }

   public static function formulariosEntregues(string $instancia, string $id = null)
   {
        try {
            $query = null;
            if ($instancia == 'Federacao') {
                $query = Federacao::when($id, function ($sql) use ($id) {
                        return $sql->where('sinodal_id', $id);
                    }, function ($sql) {
                        return $sql->where('sinodal_id', auth()->user()->sinodal_id);
                    });
            }
            if ($instancia == 'Sinodal') {
                if (Gate::check(['presidente'])) {
                    $regiaoId = self::resolverRegiaoId();
                    $query = Sinodal::query()
                        ->when($regiaoId, function ($sql) use ($regiaoId) {
                            return $sql->where('regiao_id', $regiaoId);
                        });
                } else {
                    $query = Sinodal::when($id, function ($sql) use ($id) {
                        return $sql->where('regiao_id', $id);
                    }, function ($sql) {
                        return $sql->where('regiao_id', auth()->user()->regiao_id);
                    });
                }
            }
            if ($instancia == 'Local') {
                $query = Local::when($id, function ($sql) use ($id) {
                        return $sql->where('federacao_id', $id);
                    }, function ($sql) {
                        return $sql->where('federacao_id', auth()->user()->federacao_id);
                    });
            }
            $anoReferencia = self::resolverAnoReferencia();
            $queryBase = $query->where('status', true);
            if ($instancia == 'Sinodal') {
                $queryBase->with(['diretoria', 'regiao']);
            }

            $itens = $queryBase->get();

            if ($instancia == 'Sinodal') {
                $formulariosEntregues = self::mapSinodaisFormulariosEntregues($itens, $anoReferencia);
            } else {
                $formulariosEntregues = $itens->map(function ($item) use ($instancia, $anoReferencia) {
                    $relatorioDoAno = $item->relatorios()
                        ->where('ano_referencia', $anoReferencia)
                        ->when($instancia != 'Local', function ($sql) {
                            return $sql->where('status', EstatisticaService::FORMULARIO_ENTREGUE);
                        })
                        ->get();

                    return [
                        'id' => $item->id,
                        'nome' => $item->nome,
                        'entregue' => $relatorioDoAno->count(),
                        'impacto' => $relatorioDoAno->count() ? '' : 'Estatística em risco',
                    ];
                });
            }

            return datatables()::of($formulariosEntregues)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
   }

    /**
     * Monta linhas do DataTable de sinodais com prefetch (evita N+1 S×F×L).
     *
     * @param  Collection<int, Sinodal>  $sinodais
     */
    private static function mapSinodaisFormulariosEntregues(Collection $sinodais, int $anoReferencia): Collection
    {
        if ($sinodais->isEmpty()) {
            return collect();
        }

        $sinodalIds = $sinodais->pluck('id');

        $relatoriosSinodal = FormularioSinodal::query()
            ->whereIn('sinodal_id', $sinodalIds)
            ->where('ano_referencia', $anoReferencia)
            ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
            ->get()
            ->groupBy('sinodal_id');

        $federacoes = Federacao::query()
            ->whereIn('sinodal_id', $sinodalIds)
            ->where('status', true)
            ->get(['id', 'sinodal_id'])
            ->groupBy('sinodal_id');

        $federacaoIds = $federacoes->flatten(1)->pluck('id');

        $relatoriosFederacao = $federacaoIds->isEmpty()
            ? collect()
            : FormularioFederacao::query()
                ->whereIn('federacao_id', $federacaoIds)
                ->where('ano_referencia', $anoReferencia)
                ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
                ->get()
                ->keyBy('federacao_id');

        $locais = $federacaoIds->isEmpty()
            ? collect()
            : Local::query()
                ->whereIn('federacao_id', $federacaoIds)
                ->where('status', true)
                ->get(['id', 'federacao_id'])
                ->groupBy('federacao_id');

        $localIds = $locais->flatten(1)->pluck('id');

        $locaisComRelatorio = $localIds->isEmpty()
            ? collect()
            : FormularioLocal::query()
                ->whereIn('local_id', $localIds)
                ->where('ano_referencia', $anoReferencia)
                ->pluck('local_id')
                ->unique()
                ->flip();

        $valorACI = ValorAciAno::valorPara($anoReferencia);
        $valorMinimoACI = floatval(EstatisticaService::getParametroValor('min_aci')) / 100;

        return $sinodais->map(function (Sinodal $item) use (
            $anoReferencia,
            $relatoriosSinodal,
            $federacoes,
            $relatoriosFederacao,
            $locais,
            $locaisComRelatorio,
            $valorACI,
            $valorMinimoACI
        ) {
            $relatorioDoAno = $relatoriosSinodal->get($item->id, collect());
            $retorno = [
                'id' => $item->id,
                'nome' => $item->nome,
                'entregue' => $relatorioDoAno->count(),
                'impacto' => $relatorioDoAno->count() ? '' : 'Estatística em risco',
            ];

            $fedsSinodal = $federacoes->get($item->id, collect());
            $totalFederacoes = $fedsSinodal->count();
            $totalSocios = 0;
            $totalRelatoriosFederacoes = 0;
            $totalLocais = 0;
            $totalRelatoriosLocais = 0;

            foreach ($fedsSinodal as $federacao) {
                $relatorio = $relatoriosFederacao->get($federacao->id);
                if (!empty($relatorio)) {
                    $totalSocios += intval($relatorio->perfil['ativos'] ?? 0);
                    $totalRelatoriosFederacoes++;
                }

                $locaisFed = $locais->get($federacao->id, collect());
                $totalLocais += $locaisFed->count();
                foreach ($locaisFed as $local) {
                    if ($locaisComRelatorio->has($local->id)) {
                        $totalRelatoriosLocais++;
                    }
                }
            }

            $total = $totalSocios * $valorACI * ComprovanteAciService::PORCENTAGEM_SINODAL * $valorMinimoACI;
            $retorno['aci_necessaria'] = 'R$' . number_format($total, 2, ',', '.');
            $retorno['aci_repassada'] = 'R$' . ($relatorioDoAno->isNotEmpty() ? $relatorioDoAno->first()->aci['valor_repassado'] : 0);
            $retorno['federacoes'] = "{$totalRelatoriosFederacoes}/{$totalFederacoes}";
            $retorno['locais'] = "{$totalRelatoriosLocais}/{$totalLocais}";
            $retorno['zero_resposta'] = $totalLocais > 0 && $totalRelatoriosLocais === 0;

            if ($relatorioDoAno->count() && $totalFederacoes === $totalRelatoriosFederacoes && $totalLocais > 0 && $totalRelatoriosLocais === $totalLocais) {
                $retorno['status'] = 'completo';
            } elseif ($relatorioDoAno->count() || $totalRelatoriosFederacoes > 0 || $totalRelatoriosLocais > 0) {
                $retorno['status'] = 'parcial';
            } else {
                $retorno['status'] = 'pendente';
            }

            $semRepasse = DashboardExecutivoService::parseValorAci(
                $relatorioDoAno->isNotEmpty() ? ($relatorioDoAno->first()->aci['valor_repassado'] ?? 0) : 0
            ) <= 0;
            $semLider = empty(optional($item->diretoria)->presidente)
                && empty(optional($item->diretoria)->secretario_executivo);

            $retorno['whatsapp'] = $retorno['status'] === 'completo'
                ? null
                : DashboardExecutivoService::whatsappSinodal($item, $anoReferencia, [
                    'zero_resposta' => $retorno['zero_resposta'],
                    'sem_repasse' => $semRepasse,
                    'sem_lider' => $semLider,
                ]);

            if (Gate::check(['presidente'])) {
                $retorno['progresso'] = PresidenciaService::porcentagem($totalLocais, $totalRelatoriosLocais);
                $retorno['regiao'] = $item->regiao->nome ?? '-';
            }

            return $retorno;
        });
    }

    private static function resolverAnoReferencia(): int
    {
        $ano = (int) request()->input('ano_referencia');

        if ($ano >= 2000 && $ano <= ((int) date('Y') + 1)) {
            return $ano;
        }

        return (int) EstatisticaService::getAnoReferencia();
    }

    private static function resolverRegiaoId(): ?int
    {
        $regiaoId = (int) request()->input('regiao_id');

        return $regiaoId > 0 ? $regiaoId : null;
    }

    /**
     * Retorna lista das sinodais informando se entregaram os formulários
     * e a qualidade dos formulários
     */
    public static function getFormularioSinodais()
    {
        try {
            $dados = EstatisticaService::getDadosQualidadeEstatistica()->toArray();
            return datatables()::of($dados)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }

    }


   public static function estatisticaFormulariosLocais(string $id)
   {
        try {
            $formulariosEntregues = Local::where('sinodal_id', $id)
                ->where('status', true)
                ->get()
                ->map(function ($item) {
                    return [
                        'id' => $item->id,
                        'nome' => $item->nome,
                        'entregue' => $item->relatorios()
                            ->where('ano_referencia', EstatisticaService::getAnoReferencia())
                            ->get()
                            ->count(),
                    ];
                });

        return datatables()::of($formulariosEntregues)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
    }

    /**
     * Listar usuários que visualizaram o aviso
     *
     * @param integer $id
     * @return void
     */
    public static function listarVisualizados(int $id)
    {

        try {
            $aviso = Aviso::find($id);
            $usuarios = $aviso->usuarios()
                ->get()
                ->map(function ($item) {
                    return [
                        'nome' => $item->instancia()->nome,
                        'lido' => $item->pivot->visualizado
                    ];
                })
                ->toArray();

        return datatables()::of($usuarios)->make();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile()
            ]);
        }
    }

}
