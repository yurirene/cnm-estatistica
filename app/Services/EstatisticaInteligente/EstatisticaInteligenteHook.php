<?php

namespace App\Services\EstatisticaInteligente;

use App\Jobs\GerarAnaliseEstatisticaJob;
use App\Models\Federacao;
use App\Models\Local;
use App\Models\Sinodal;
use App\Services\Estatistica\EstatisticaService;

final class EstatisticaInteligenteHook
{
    public static function aposFormularioLocal(string $localId): void
    {
        $local = Local::query()->find($localId);
        if (! $local) {
            return;
        }

        self::gerar(app(AlvoAnaliseResolver::class)->aposLocal($local));
    }

    public static function aposFormularioFederacao(string $federacaoId): void
    {
        $federacao = Federacao::query()->find($federacaoId);
        if (! $federacao) {
            return;
        }

        self::gerar(app(AlvoAnaliseResolver::class)->aposFederacao($federacao));
    }

    public static function aposFormularioSinodal(string $sinodalId): void
    {
        $sinodal = Sinodal::query()->find($sinodalId);
        if (! $sinodal) {
            return;
        }

        self::gerar(app(AlvoAnaliseResolver::class)->aposSinodal($sinodal));
    }

    /**
     * @param  array<int, array{nivel: \App\Services\EstatisticaInteligente\Enums\NivelEstatisticoEnum, id: string}>  $alvos
     */
    private static function gerar(array $alvos): void
    {
        $ano = EstatisticaService::getAnoReferencia();

        foreach ($alvos as $alvo) {
            GerarAnaliseEstatisticaJob::dispatch(
                $alvo['nivel']->value,
                $alvo['id'],
                $ano,
            );
        }
    }
}
