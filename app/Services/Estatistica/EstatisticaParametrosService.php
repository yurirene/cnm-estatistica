<?php

namespace App\Services\Estatistica;

use App\Models\FormularioSinodal;
use App\Models\Parametro;
use App\Models\ValorAciAno;
use Illuminate\Support\Collection;

class EstatisticaParametrosService
{
    private static ?int $anoReferenciaCache = null;

    /** @var array<string, mixed> */
    private static array $parametroValorCache = [];

    public static function limparCacheParametros(): void
    {
        self::$anoReferenciaCache = null;
        self::$parametroValorCache = [];
    }

    public static function atualizarParametro(array $request) : void
    {
        $valor = $request['valor'];
        if (in_array($valor,['true', 'false'])) {
            $valor = $request['valor'] == 'true' ? 'SIM' : 'NAO';
        }
        try {
            $parametro = Parametro::find($request['id']);
            $parametro->update([
                'valor' => $valor
            ]);
            self::limparCacheParametros();
            self::sincronizarValorAciAno($parametro->nome, $valor);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public static function atualizarValorAciAno(array $request): void
    {
        $ano = (int) ($request['ano'] ?? 0);
        if ($ano < 2000) {
            throw new \InvalidArgumentException('Ano inválido');
        }

        ValorAciAno::sincronizar($ano, $request['valor'] ?? 0);
        self::espelharValorAciCorrente($ano, ValorAciAno::parseValor($request['valor'] ?? 0));
    }

    private static function sincronizarValorAciAno(string $nome, mixed $valor): void
    {
        if ($nome === 'valor_aci') {
            $ano = (int) self::getAnoReferencia();
            if ($ano > 0) {
                ValorAciAno::sincronizar($ano, $valor);
            }

            return;
        }

        if ($nome === 'ano_referencia') {
            $ano = (int) $valor;
            $valorAci = Parametro::where('nome', 'valor_aci')->first()?->valor;
            if ($ano > 0 && $valorAci !== null) {
                ValorAciAno::firstOrCreate(
                    ['ano' => $ano],
                    ['valor' => ValorAciAno::parseValor($valorAci)]
                );
            }
        }
    }

    private static function espelharValorAciCorrente(int $ano, float $valor): void
    {
        if ($ano !== (int) self::getAnoReferencia()) {
            return;
        }

        Parametro::where('nome', 'valor_aci')->update([
            'valor' => number_format($valor, 2, ',', '.'),
        ]);
    }

    public static function getParametros() : Collection
    {
        try {
            return Parametro::get()->map(function($item) {
                return [
                    'id' => $item->id,
                    'nome' => $item->nome,
                    'valor' => $item->valor,
                    'label' => $item->descricao,
                    'tipo' => $item->tipo
                ];
            });
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public static function getAnoReferenciaFormularios() : array
    {
        return FormularioSinodal::selectRaw('DISTINCT(ano_referencia) as ano_referencia')
            ->groupBy('ano_referencia')
            ->get()
            ->pluck('ano_referencia', 'ano_referencia')
            ->toArray();
    }

    /**
     * Método centralizador do Ano de Referência dos dados
     *
     * @return integer
     */
    public static function getAnoReferencia() : int
    {
        if (self::$anoReferenciaCache !== null) {
            return self::$anoReferenciaCache;
        }

        self::$anoReferenciaCache = (int) self::getParametroValor('ano_referencia');

        return self::$anoReferenciaCache;
    }

    /**
     * Lê um parâmetro por nome com memoização por request/processo.
     */
    public static function getParametroValor(string $nome): mixed
    {
        if (array_key_exists($nome, self::$parametroValorCache)) {
            return self::$parametroValorCache[$nome];
        }

        $parametro = Parametro::where('nome', $nome)->first();
        self::$parametroValorCache[$nome] = $parametro?->valor;

        return self::$parametroValorCache[$nome];
    }

    /**
     * Método centralizador do parâmetro de quantidade mínima de relatórios
     *
     * @param string $instancia
     *
     * @return integer
     */
    public static function getPorcentagemMinimaEntrega(string $instancia) : int
    {
        return (int) self::getParametroValor("min_{$instancia}");
    }
}
