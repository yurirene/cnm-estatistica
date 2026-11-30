<?php

namespace App\Services\Gamificacao;

use App\Models\Gamificacao\Placar;
use App\Services\Gamificacao\Enums\Liga;
use App\Services\Gamificacao\Enums\NaturezaInstancia;
use App\Services\Gamificacao\Guards\EscritorPlacar;
use Illuminate\Support\Facades\DB;

class GamificacaoRankingService
{
    public function recalcular(NaturezaInstancia $natureza, Liga $liga, string $ciclo, int $ano): void
    {
        EscritorPlacar::executar(function () use ($natureza, $liga, $ciclo, $ano) {
            $query = Placar::withoutGlobalScopes()
                ->where('ciclo', $ciclo)
                ->where('ano_referencia', $ano)
                ->where('liga', $liga->value);

            if ($natureza === NaturezaInstancia::Sinodal) {
                $query->whereNotNull('sinodal_id');
            } else {
                $query->whereNotNull('federacao_id');
            }

            $placares = $query->orderByDesc('pontos_ano')
                ->orderByDesc('percentual_aci')
                ->orderByDesc('percentual_evangelismo')
                ->orderByDesc('socios_ativos')
                ->orderBy('id')
                ->get(['id']);

            $total = $placares->count();
            if ($total === 0) {
                return;
            }

            $caseParts = [];
            $bindings = [];
            $ids = [];
            $posicao = 1;
            foreach ($placares as $placar) {
                $caseParts[] = 'WHEN ? THEN ?';
                $bindings[] = $placar->id;
                $bindings[] = $posicao;
                $ids[] = $placar->id;
                $posicao++;
            }

            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $bindings[] = $total;
            $bindings[] = now()->toDateTimeString();
            foreach ($ids as $id) {
                $bindings[] = $id;
            }

            DB::update(
                'UPDATE gamificacao_placares SET posicao_liga = CASE id ' . implode(' ', $caseParts)
                    . " END, total_na_liga = ?, updated_at = ? WHERE id IN ({$placeholders})",
                $bindings
            );
        });
    }
}
