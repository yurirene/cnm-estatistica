<?php

namespace App\Services\Gamificacao;

use App\Jobs\RecalcularGamificacaoJob;
use App\Models\Federacao;
use App\Models\Local;
use App\Services\Gamificacao\Enums\NaturezaInstancia;
use App\Services\Gamificacao\Enums\OrigemAuditoria;

class GamificacaoHook
{
    public static function aposFormularioLocal(string $localId): void
    {
        $local = Local::find($localId);
        if (! $local) {
            return;
        }

        if ($local->federacao_id) {
            self::federacao($local->federacao_id);
        }
        if ($local->sinodal_id) {
            self::sinodal($local->sinodal_id);
        } elseif ($local->federacao?->sinodal_id) {
            self::sinodal($local->federacao->sinodal_id);
        }
    }

    public static function aposFormularioFederacao(string $federacaoId): void
    {
        $federacao = Federacao::find($federacaoId);
        self::federacao($federacaoId);
        if ($federacao?->sinodal_id) {
            self::sinodal($federacao->sinodal_id);
        }
    }

    public static function aposFormularioSinodal(string $sinodalId): void
    {
        self::sinodal($sinodalId, OrigemAuditoria::Formulario);
    }

    public static function aposAci(string $sinodalId, ?int $ano = null): void
    {
        self::sinodal($sinodalId, OrigemAuditoria::Aci, $ano);
    }

    public static function aposComissaoExecutiva(string $sinodalId): void
    {
        self::sinodal($sinodalId, OrigemAuditoria::Ce);
    }

    private static function sinodal(
        string $sinodalId,
        OrigemAuditoria $origem = OrigemAuditoria::Formulario,
        ?int $ano = null
    ): void {
        RecalcularGamificacaoJob::dispatch(
            NaturezaInstancia::Sinodal->value,
            $sinodalId,
            $ano,
            $origem->value,
        );
    }

    private static function federacao(string $federacaoId): void
    {
        RecalcularGamificacaoJob::dispatch(
            NaturezaInstancia::Federacao->value,
            $federacaoId,
        );
    }
}
