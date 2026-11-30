<?php

namespace App\Services\Congresso;

use App\Models\Federacao;
use App\Models\Sinodal;
use Illuminate\Support\Facades\DB;

class CongressoQuorumService
{
    /**
     * Lista sinodais ativas com suas federações e contadores de delegados confirmados
     */
    public function getSinodaisComFederacoesQuorum(?int $reuniaoId = null)
    {
        // Buscar sinodais ativas com região
        $sinodais = Sinodal::with('regiao:id,nome')
            ->select([
                'sinodais.id',
                'sinodais.nome',
                'sinodais.sigla',
                'sinodais.regiao_id',
            ])
            ->leftJoin('congresso_nacional_delegados as delegados_sinodal', function ($join) use ($reuniaoId) {
                $join->on('delegados_sinodal.sinodal_id', '=', 'sinodais.id')
                    ->whereNull('delegados_sinodal.federacao_id')
                    ->where('delegados_sinodal.pago', '=', 1)
                    ->where('delegados_sinodal.credencial', '=', 1)
                    ->where('delegados_sinodal.reuniao_id', $reuniaoId);
            })
            ->where('sinodais.status', 1)
            ->whereNull('sinodais.deleted_at')
            ->groupBy('sinodais.id', 'sinodais.nome', 'sinodais.sigla', 'sinodais.regiao_id')
            ->selectRaw('COUNT(delegados_sinodal.id) as total_delegados_sinodal')
            ->orderBy('sinodais.nome')
            ->get();

        // Para cada sinodal, buscar suas federações
        foreach ($sinodais as $sinodal) {
            $federacoes = Federacao::select([
                    'federacoes.id',
                    'federacoes.nome',
                ])
                ->leftJoin('congresso_nacional_delegados', function ($join) {
                    $join->on('congresso_nacional_delegados.federacao_id', '=', 'federacoes.id')
                        ->where('congresso_nacional_delegados.pago', '=', 1)
                        ->where('congresso_nacional_delegados.credencial', '=', 1);
                })
                ->where('federacoes.sinodal_id', $sinodal->id)
                ->where('federacoes.status', 1)
                ->whereNull('federacoes.deleted_at')
                ->groupBy('federacoes.id', 'federacoes.nome')
                ->selectRaw('COUNT(congresso_nacional_delegados.id) as total_delegados')
                ->orderBy('federacoes.nome')
                ->get();

            $sinodal->federacoes = $federacoes;
        }

        return $sinodais;
    }

    /**
     * Calcula totalizador para quórum (opcionalmente filtrado por reunião)
     */
    public function getTotalizadorQuorum(?int $reuniaoId = null): array
    {
        // Total de federações ativas
        $totalFederacoes = Federacao::where('status', 1)
            ->whereNull('deleted_at')
            ->count();

        // Total de sinodais ativas
        $totalSinodais = Sinodal::where('status', 1)
            ->whereNull('deleted_at')
            ->count();

        $queryDelegadosFederacao = DB::table('federacoes')
            ->join('congresso_nacional_delegados', 'congresso_nacional_delegados.federacao_id', '=', 'federacoes.id')
            ->where('federacoes.status', 1)
            ->whereNull('federacoes.deleted_at')
            ->where('congresso_nacional_delegados.pago', 1)
            ->where('congresso_nacional_delegados.credencial', 1);

        $queryDelegadosSinodal = DB::table('sinodais')
            ->join('congresso_nacional_delegados', 'congresso_nacional_delegados.sinodal_id', '=', 'sinodais.id')
            ->where('sinodais.status', 1)
            ->whereNull('sinodais.deleted_at')
            ->whereNull('congresso_nacional_delegados.federacao_id')
            ->where('congresso_nacional_delegados.pago', 1)
            ->where('congresso_nacional_delegados.credencial', 1);

        if ($reuniaoId !== null) {
            $queryDelegadosFederacao->where('congresso_nacional_delegados.reuniao_id', $reuniaoId);
            $queryDelegadosSinodal->where('congresso_nacional_delegados.reuniao_id', $reuniaoId);
        } else {
            $queryDelegadosFederacao->whereNull('congresso_nacional_delegados.reuniao_id');
            $queryDelegadosSinodal->whereNull('congresso_nacional_delegados.reuniao_id');
        }

        $federacoesComDelegado = $queryDelegadosFederacao->distinct('federacoes.id')->count('federacoes.id');
        $sinodaisComDelegado = $queryDelegadosSinodal->distinct('sinodais.id')->count('sinodais.id');

        // Cálculo de quórum
        $quorumSinodais = ceil(($totalSinodais * 0.5) + 1);
        $quorumFederacoes = ceil($totalFederacoes / 3);

        return [
            'total_federacoes' => $totalFederacoes,
            'total_sinodais' => $totalSinodais,
            'federacoes_com_delegado' => $federacoesComDelegado,
            'sinodais_com_delegado' => $sinodaisComDelegado,
            'quorum_sinodais' => $quorumSinodais,
            'quorum_federacoes' => $quorumFederacoes,
            'atingiu_quorum_sinodais' => $sinodaisComDelegado >= $quorumSinodais,
            'atingiu_quorum_federacoes' => $federacoesComDelegado >= $quorumFederacoes,
        ];
    }
}
