<?php

namespace App\Services\Estatistica;

use App\Exports\BaseDadosFormularioExport;
use App\Models\Federacao;
use App\Models\FormularioSinodal;
use App\Models\Local;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;

class EstatisticaService
{

    public const FORMULARIO_ENTREGUE = 1;
    public const FORMULARIO_RESPOSTA_PARCIAL = 0;
    public const FORMULARIO_NAO_RESPONDIDO = -1;

    public static function exportarExcel(array $request)
    {
        $formulario_base = FormularioSinodal::with(['sinodal', 'sinodal.regiao'])
            ->where('ano_referencia', $request['ano_referencia'])
            ->whereNotNull('aci')
            ->first()
            ->toArray();
        $dados = collect($formulario_base)->except([
            'id',
            'created_at',
            'updated_at',
            'deleted_at',
            'sinodal_id',
            'sinodal.id',
            'sinodal.sigla',
            'sinodal.data_organizacao',
            'sinodal.sinodo',
            'sinodal.midias_sociais',
            'sinodal.regiao_id',
            'sinodal.status',
            'sinodal.created_at',
            'sinodal.updated_at',
            'sinodal.deleted_at'
        ]);
        $campos = [];
        $somente_colunas = [];
        foreach ($dados as $coluna_master => $coluna) {
            if (!is_array($coluna)) {
                $campos[] = $coluna_master;
                $somente_colunas[] = $coluna_master;
                continue;
            }
            $campos[$coluna_master] = array_keys($coluna);
            array_push($somente_colunas, ...array_keys($coluna));
        }
        return Excel::download(
            new BaseDadosFormularioExport(
                $campos,
                $somente_colunas,
                $request['ano_referencia']
            ),
            'base_dados_' . $request['ano_referencia'] . '_' . date('his') . '.xlsx'
        );

    }

    /**
     * Retorna a collection com os ids das federações e se entregaram os relatórios
     */
    public static function getDadosFormularioFederacao(string $idSinodal, int $ano): Collection
    {
        try {
            return Federacao::where('sinodal_id', $idSinodal)
            ->where('status', true)
            ->get()
            ->map(function ($item) use ($ano) {
                return [
                    'id' => $item->id,
                    'formulario' => $item->relatorios()
                        ->where('ano_referencia', $ano)
                        ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
                        ->get()
                        ->count(),
                ];
            });
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Retorna a porcentagem formatada da relação de formuários preenchidos das federações
     */
    public static function getPorcentagemFormularioFederacao(string $idSinodal, int $ano): string
    {
        try {
            $federacoes = self::getDadosFormularioFederacao($idSinodal, $ano);
            $formularios = $federacoes->where('formulario', '!=', 0)->count();
            $porcentagem = 0;
            if ($federacoes->count() != 0) {
                $porcentagem = round(($formularios * 100) / $federacoes->count(), 2);
            }
            return "{$porcentagem}% ({$formularios} de {$federacoes->count()})";
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Retorna a collection com os ids das locais e se entregaram os relatórios
     */
    public static function getDadosFormularioLocal(string $idSinodal, int $ano): Collection
    {
        try {
            return Local::where('sinodal_id', $idSinodal)
                ->where('status', true)
                ->whereHas('federacao', function ($sql) {
                    return $sql->where('federacoes.status', true);
                })
                ->get()
                ->map(function ($item) use ($ano) {
                    return [
                        'id' => $item->id,
                        'formulario' => $item->relatorios()
                            ->where('ano_referencia', $ano)
                            ->get()
                            ->count(),
                    ];
                });
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Retorna a porcentagem formatada da relação de formuários preenchidos das locais
     */
    public static function getPorcentagemFormularioLocal($idSinodal, $ano): string
    {
        try {
            $locais = self::getDadosFormularioLocal($idSinodal, $ano);
            $formularios = $locais->where('formulario', '!=', 0)->count();
            $porcentagem = 0;
            if ($locais->count() != 0) {
                $porcentagem = round(($formularios * 100) / $locais->count(), 2);
            }
            return "{$porcentagem}% ({$formularios} de {$locais->count()})";
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Responsável por listar todas as federações e atualizar seus resultados estatísticos
     *
     * @return void
     */
    public static function atualizarTodosOsDados(): void
    {
        \App\Jobs\RebuildFormulariosAutomaticosJob::dispatch(
            EstatisticaService::getAnoReferencia()
        );
    }

    /**
     * Retorna o valor float da porcentagem de entraga dos formulários da ump local buscados pelo
     * id da federação e ano de referência
     *
     * @param string $idFederacao
     * @param integer $anoReferencia
     * @return float
     */
    public static function getValorPorcentagemEntregaFormularioUMPLocal(string $idFederacao, int $anoReferencia): float
    {
        $locais = Local::where('federacao_id', $idFederacao)
            ->where('status', true)
            ->get()
            ->map(function ($item) use ($anoReferencia) {
                return [
                    'id' => $item->id,
                    'formulario' => $item->relatorios()
                        ->where('ano_referencia', $anoReferencia)
                        ->get()
                        ->count(),
                ];
            });

        $formulariosEntregues = $locais->where('formulario', '!=', 0)->count();
        $porcentagem = 0;

        if ($locais->count() != 0) {
            $porcentagem = round(($formulariosEntregues * 100) / $locais->count(), 2);
        }
        return $porcentagem;
    }

    /**
     * Retorna o valor float da porcentagem de entraga dos formulários da federação buscados pelo
     * id da sinodal e ano de referência
     *
     * @param string $idSinodal
     * @param integer $anoReferencia
     * @return float
     */
    public static function getValorPorcentagemEntregaFormularioFederacao(string $idSinodal, int $anoReferencia): float
    {

        $federacoes = Federacao::where('sinodal_id', $idSinodal)
            ->where('status', true)
            ->get()
            ->map(function ($item) use ($anoReferencia) {
                return [
                    'id' => $item->id,
                    'formulario' => $item->relatorios()
                        ->where('ano_referencia', $anoReferencia)
                        ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
                        ->get()
                        ->count(),
                ];
            });

        $formulariosEntregues = $federacoes->where('formulario', '!=', 0)->count();
        $porcentagem = 0;

        if ($federacoes->count() != 0) {
            $porcentagem = round(($formulariosEntregues * 100) / $federacoes->count(), 2);
        }

        return $porcentagem;
    }

    // ------------------------------------------------------------------
    // Delegação (facade) – Parâmetros
    // ------------------------------------------------------------------

    public static function limparCacheParametros(): void
    {
        EstatisticaParametrosService::limparCacheParametros();
    }

    public static function atualizarParametro(array $request) : void
    {
        EstatisticaParametrosService::atualizarParametro($request);
    }

    public static function atualizarValorAciAno(array $request): void
    {
        EstatisticaParametrosService::atualizarValorAciAno($request);
    }

    public static function getParametros() : Collection
    {
        return EstatisticaParametrosService::getParametros();
    }

    public static function getAnoReferenciaFormularios() : array
    {
        return EstatisticaParametrosService::getAnoReferenciaFormularios();
    }

    /**
     * Método centralizador do Ano de Referência dos dados
     */
    public static function getAnoReferencia() : int
    {
        return EstatisticaParametrosService::getAnoReferencia();
    }

    /**
     * Lê um parâmetro por nome com memoização por request/processo.
     */
    public static function getParametroValor(string $nome): mixed
    {
        return EstatisticaParametrosService::getParametroValor($nome);
    }

    /**
     * Método centralizador do parâmetro de quantidade mínima de relatórios
     */
    public static function getPorcentagemMinimaEntrega(string $instancia) : int
    {
        return EstatisticaParametrosService::getPorcentagemMinimaEntrega($instancia);
    }

    // ------------------------------------------------------------------
    // Delegação (facade) – Qualidade / Ranking
    // ------------------------------------------------------------------

    public static function calcularQualidade(string $sinodal, int $ano): int
    {
        return EstatisticaQualidadeRankingService::calcularQualidade($sinodal, $ano);
    }

    public static function atualizarRanking()
    {
        return EstatisticaQualidadeRankingService::atualizarRanking();
    }

    public static function getDadosQualidadeEstatistica(): Collection
    {
        return EstatisticaQualidadeRankingService::getDadosQualidadeEstatistica();
    }

    public static function getPontuacaoUltimaAtualizacao(string $sinodalId, int $anoReferencia): string
    {
        return EstatisticaQualidadeRankingService::getPontuacaoUltimaAtualizacao($sinodalId, $anoReferencia);
    }

    // ------------------------------------------------------------------
    // Delegação (facade) – Relatório geral
    // ------------------------------------------------------------------

    public static function atualizarRelatorioGeral()
    {
        return EstatisticaRelatorioGeralService::atualizarRelatorioGeral();
    }

    public static function getDadosRelatorioGeral(int $anoReferencia, $regiaoId = null): array
    {
        return EstatisticaRelatorioGeralService::getDadosRelatorioGeral($anoReferencia, $regiaoId);
    }
}
