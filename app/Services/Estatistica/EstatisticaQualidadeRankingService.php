<?php

namespace App\Services\Estatistica;

use App\Models\Estatistica\Ranking;
use App\Models\Federacao;
use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\FormularioSinodal;
use App\Models\Local;
use App\Models\Sinodal;
use Illuminate\Support\Collection;

class EstatisticaQualidadeRankingService
{
    /**
     * Faz o calculo da qualidade do relatório, levando em consideração
     * somente os relatórios das locais que fazem parte das federações que entregaram
     */
    public static function calcularQualidade(string $sinodal, int $ano): int
    {
        try {
            $federacoes = Federacao::where('sinodal_id', $sinodal)
                ->where('status', true)
                ->whereHas('relatorios', function ($sql) use ($ano) {
                    return $sql->where('ano_referencia', $ano);
                })
                ->get()
                ->pluck('id');
            $total_locais = $locais = Local::where('sinodal_id', $sinodal)
                ->where('status', true)
                ->whereHas('federacao', function ($sql) {
                    return $sql->where('federacoes.status', true);
                })
                ->get()
                ->count();
            $locais = Local::where('status', true)
                ->whereIn('federacao_id', $federacoes)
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
            $formularios = $locais->where('formulario', '!=', 0)->count();
            if ($locais->count() == 0) {
                return 0;
            }
            $qualidade = ($formularios * 100) / $total_locais;
            return ceil($qualidade) > 100 ? 100 : ceil($qualidade);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Lista os dados e orderna por qualidade salvando ou atualizando
     * posteriormente no banco de dados
     */
    public static function atualizarRanking()
    {
        try {
            $dados = self::getDadosQualidadeEstatistica()
                ->sortByDesc('qualidade')
                ->groupBy('qualidade');
            $posicao = 1;
            foreach ($dados as $dado) {
                foreach ($dado as $sinodal) {
                    Ranking::updateOrCreate([
                        'sinodal_id' => $sinodal['id'],
                        'ano_referencia' => $sinodal['ano']
                    ], [
                        'sinodal_id' => $sinodal['id'],
                        'pontuacao' => $sinodal['qualidade'],
                        'ano_referencia' => $sinodal['ano'],
                        'posicao' => $posicao,
                        'form_fed_entregue' => $sinodal['qtd_fomr_fed'],
                        'form_local_entregue' => $sinodal['qtd_fomr_local']
                    ]);
                }
                $posicao++;
            }
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Retorna uma collection contendo os dados necessários para atulizar o ranking
     * e listar no dataTable de Relatórios Estatísticos
     */
    public static function getDadosQualidadeEstatistica(): Collection
    {
        $ano = EstatisticaParametrosService::getAnoReferencia();
        $sinodais = Sinodal::whereNull('deleted_at')
            ->with('regiao')
            ->orderBy('regiao_id')
            ->orderBy('nome')
            ->get();

        if ($sinodais->isEmpty()) {
            return collect();
        }

        $sinodalIds = $sinodais->pluck('id');

        $sinodalEntregues = FormularioSinodal::query()
            ->whereIn('sinodal_id', $sinodalIds)
            ->where('ano_referencia', $ano)
            ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
            ->get(['sinodal_id'])
            ->groupBy('sinodal_id')
            ->map->count();

        $federacoes = Federacao::query()
            ->whereIn('sinodal_id', $sinodalIds)
            ->where('status', true)
            ->get(['id', 'sinodal_id']);

        $federacaoIds = $federacoes->pluck('id');
        $federacoesPorSinodal = $federacoes->groupBy('sinodal_id');

        $fedEntreguesIds = $federacaoIds->isEmpty()
            ? collect()
            : FormularioFederacao::query()
                ->whereIn('federacao_id', $federacaoIds)
                ->where('ano_referencia', $ano)
                ->where('status', EstatisticaService::FORMULARIO_ENTREGUE)
                ->pluck('federacao_id')
                ->unique()
                ->flip();

        // Qualidade: federações com qualquer relatório no ano (sem filtrar status)
        $fedComRelatorioQualidade = $federacaoIds->isEmpty()
            ? collect()
            : FormularioFederacao::query()
                ->whereIn('federacao_id', $federacaoIds)
                ->where('ano_referencia', $ano)
                ->pluck('federacao_id')
                ->unique()
                ->flip();

        $locais = $federacaoIds->isEmpty()
            ? collect()
            : Local::query()
                ->whereIn('sinodal_id', $sinodalIds)
                ->where('status', true)
                ->whereIn('federacao_id', $federacaoIds)
                ->get(['id', 'sinodal_id', 'federacao_id']);

        $locaisPorSinodal = $locais->groupBy('sinodal_id');
        $localIds = $locais->pluck('id');

        $locaisComRelatorio = $localIds->isEmpty()
            ? collect()
            : FormularioLocal::query()
                ->whereIn('local_id', $localIds)
                ->where('ano_referencia', $ano)
                ->pluck('local_id')
                ->unique()
                ->flip();

        $rankingsAnteriores = Ranking::query()
            ->whereIn('sinodal_id', $sinodalIds)
            ->where('ano_referencia', $ano - 1)
            ->get()
            ->keyBy('sinodal_id');

        return $sinodais->map(function (Sinodal $item) use (
            $ano,
            $sinodalEntregues,
            $federacoesPorSinodal,
            $fedEntreguesIds,
            $fedComRelatorioQualidade,
            $locaisPorSinodal,
            $locaisComRelatorio,
            $rankingsAnteriores
        ) {
            $nome = str_replace('Sinodal', 'S', $item->nome);
            $nome = str_replace('Confederação', 'C', $nome);
            $nome = str_replace(['Mocidade', 'Mocidades'], 'M', $nome);

            if ($item->status == 0) {
                $nome .= ' (Inativa)';
            }

            $feds = $federacoesPorSinodal->get($item->id, collect());
            $totalFed = $feds->count();
            $qtdFedEntregue = $feds->filter(fn ($fed) => $fedEntreguesIds->has($fed->id))->count();
            $porcentagemFed = $totalFed != 0
                ? round(($qtdFedEntregue * 100) / $totalFed, 2)
                : 0;

            $locaisSinodal = $locaisPorSinodal->get($item->id, collect());
            $totalLocal = $locaisSinodal->count();
            $qtdLocalEntregue = $locaisSinodal->filter(fn ($local) => $locaisComRelatorio->has($local->id))->count();
            $porcentagemLocal = $totalLocal != 0
                ? round(($qtdLocalEntregue * 100) / $totalLocal, 2)
                : 0;

            $fedIdsComRelatorio = $feds
                ->filter(fn ($fed) => $fedComRelatorioQualidade->has($fed->id))
                ->pluck('id')
                ->flip();

            $locaisQualidade = $locaisSinodal->filter(fn ($local) => $fedIdsComRelatorio->has($local->federacao_id));
            $formulariosQualidade = $locaisQualidade->filter(fn ($local) => $locaisComRelatorio->has($local->id))->count();

            if ($locaisQualidade->count() == 0) {
                $qualidade = 0;
            } else {
                $qualidade = ($formulariosQualidade * 100) / $totalLocal;
                $qualidade = ceil($qualidade) > 100 ? 100 : (int) ceil($qualidade);
            }

            $ranking = $rankingsAnteriores->get($item->id);
            $ultimaPontuacao = ($ranking->pontuacao ?? '0') . ' (' . ($ranking->posicao ?? '0') . ')';

            return [
                'id' => $item->id,
                'ano' => $ano,
                'nome' => $nome,
                'entregue' => (int) ($sinodalEntregues[$item->id] ?? 0),
                'federacoes' => "{$porcentagemFed}% ({$qtdFedEntregue} de {$totalFed})",
                'locais' => "{$porcentagemLocal}% ({$qtdLocalEntregue} de {$totalLocal})",
                'qtd_fomr_fed' => $qtdFedEntregue,
                'qtd_fomr_local' => $qtdLocalEntregue,
                'qualidade' => $qualidade,
                'ultima_pontuacao' => $ultimaPontuacao,
                'regiao' => $item->regiao->nome,
            ];
        });
    }

    /**
     * Retorna a posição da última atualização de ranking da sinodal
     *
     * @param string $sinodalId
     * @param integer $anoReferencia
     * @return string
     */
    public static function getPontuacaoUltimaAtualizacao(string $sinodalId, int $anoReferencia): string
    {
        $ranking = Ranking::where('sinodal_id', $sinodalId)
            ->where('ano_referencia', $anoReferencia - 1)
            ->first();
        return ($ranking->pontuacao ?? '0') . " (" . ($ranking->posicao ?? '0') .")";
    }
}
