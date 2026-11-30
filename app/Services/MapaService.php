<?php

namespace App\Services;

use App\Models\Estado;
use App\Models\Federacao;
use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\Local;
use App\Services\Estatistica\EstatisticaService;
use App\Services\Instancias\DashboardExecutivoService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;

class MapaService
{
    private const CACHE_TTL_SECONDS = 600;

    /** @var array<string, array> */
    private static array $totalizadorCache = [];

    public static function limparCache(): void
    {
        self::$totalizadorCache = [];
    }

    public static function getEstadosUsuario()
    {
        $estados = Estado::when(!Gate::check(['presidente']), function ($query) {
                return $query->where('regiao_id', auth()->user()->regiao_id);
            })
            ->get()
            ->map(function ($item) {
                return 'br-' . strtolower($item->sigla);
            });

        return $estados;
    }

    public static function getDefaultMap()
    {
        if (Auth::user()->admin) {
            return AdministradorService::getMapa();
        }

        $ano = (string) EstatisticaService::getAnoReferencia();
        $escopo = Gate::check(['presidente'])
            ? 'nacional'
            : 'regiao:' . (auth()->user()->regiao_id ?? '0');
        $cacheKey = "mapa.default.{$ano}.{$escopo}";

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($ano) {
            $estadoKeys = self::getEstadosUsuario();
            if ($estadoKeys->isEmpty()) {
                return [];
            }

            $siglas = $estadoKeys->map(function ($key) {
                $parts = explode('-', $key);

                return strtoupper($parts[1] ?? '');
            })->filter()->values();

            $estados = Estado::whereIn('sigla', $siglas)->get()->keyBy(function (Estado $estado) {
                return 'br-' . strtolower($estado->sigla);
            });

            $agregados = self::agregarPorEstados($estados->values(), (int) $ano);

            $data = [];
            foreach ($estadoKeys as $estadoKey) {
                $estado = $estados->get($estadoKey);
                $totais = $estado
                    ? ($agregados[$estado->id] ?? self::totalizadorVazio())
                    : self::totalizadorVazio();

                $data[] = [
                    'hc-key' => $estadoKey,
                    'n_socios' => $totais['n_socios'],
                    'n_umps' => $totais['n_umps'],
                    'n_federacoes' => $totais['n_federacoes'],
                    'taxa_resposta' => $totais['taxa_resposta'],
                    'aci' => $totais['aci'],
                ];
            }

            return $data;
        });
    }

    public static function getTotalizador(string $estado, ?string $filtroAno = null): array
    {
        try {
            $ano = $filtroAno ?: (string) EstatisticaService::getAnoReferencia();
            $cacheKey = $estado . '|' . $ano;
            if (isset(self::$totalizadorCache[$cacheKey])) {
                return self::$totalizadorCache[$cacheKey];
            }

            $sigla = explode('-', $estado);
            $estadoModel = Estado::where('sigla', strtoupper($sigla[1] ?? ''))->first();
            if (!$estadoModel) {
                return self::$totalizadorCache[$cacheKey] = self::totalizadorVazio();
            }

            $agregados = self::agregarPorEstados(collect([$estadoModel]), (int) $ano);
            $resultado = $agregados[$estadoModel->id] ?? self::totalizadorVazio();

            return self::$totalizadorCache[$cacheKey] = $resultado;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    /**
     * Agrega métricas do mapa para um conjunto de estados em poucas queries.
     *
     * @param  Collection<int, Estado>  $estados
     * @return array<int, array{n_socios:int,n_umps:int,n_federacoes:int,taxa_resposta:float,aci:float}>
     */
    private static function agregarPorEstados(Collection $estados, int $ano): array
    {
        if ($estados->isEmpty()) {
            return [];
        }

        $estadoIds = $estados->pluck('id')->all();
        $resultado = [];
        foreach ($estadoIds as $estadoId) {
            $resultado[$estadoId] = self::totalizadorVazio();
        }

        $umpsAtivas = Local::query()
            ->selectRaw('estado_id, COUNT(*) as total')
            ->whereIn('estado_id', $estadoIds)
            ->where('status', 1)
            ->groupBy('estado_id')
            ->pluck('total', 'estado_id');

        $federacoesAtivas = Federacao::query()
            ->selectRaw('estado_id, COUNT(*) as total')
            ->whereIn('estado_id', $estadoIds)
            ->where('status', 1)
            ->groupBy('estado_id')
            ->pluck('total', 'estado_id');

        $federacoesPorEstado = Federacao::query()
            ->whereIn('estado_id', $estadoIds)
            ->where('status', 1)
            ->get(['id', 'estado_id'])
            ->groupBy('estado_id');

        $formulariosLocais = FormularioLocal::query()
            ->select(['formularios_local_v1.perfil', 'locais.estado_id', 'locais.status as local_status'])
            ->join('locais', 'locais.id', '=', 'formularios_local_v1.local_id')
            ->whereNull('formularios_local_v1.deleted_at')
            ->whereIn('locais.estado_id', $estadoIds)
            ->where('formularios_local_v1.ano_referencia', $ano)
            ->get()
            ->groupBy('estado_id');

        $federacaoIds = $federacoesPorEstado->flatten(1)->pluck('id')->all();
        $formulariosFederacao = empty($federacaoIds)
            ? collect()
            : FormularioFederacao::query()
                ->whereIn('federacao_id', $federacaoIds)
                ->where('ano_referencia', $ano)
                ->get(['federacao_id', 'aci'])
                ->groupBy('federacao_id');

        foreach ($estadoIds as $estadoId) {
            $formsEstado = $formulariosLocais->get($estadoId, collect());
            $nSocios = 0;
            $umpsEntregues = 0;
            foreach ($formsEstado as $formulario) {
                $perfil = is_array($formulario->perfil)
                    ? $formulario->perfil
                    : (json_decode($formulario->perfil ?? '{}', true) ?: []);
                $nSocios += (int) ($perfil['ativos'] ?? 0) + (int) ($perfil['cooperadores'] ?? 0);
                if ((int) $formulario->local_status === 1) {
                    $umpsEntregues++;
                }
            }

            $umpsAtivasEstado = (int) ($umpsAtivas[$estadoId] ?? 0);
            $taxaResposta = $umpsAtivasEstado > 0
                ? round(($umpsEntregues * 100) / $umpsAtivasEstado, 1)
                : 0;

            $aci = 0.0;
            foreach ($federacoesPorEstado->get($estadoId, collect()) as $federacao) {
                foreach ($formulariosFederacao->get($federacao->id, collect()) as $formularioFederacao) {
                    $aciPayload = is_array($formularioFederacao->aci)
                        ? $formularioFederacao->aci
                        : (json_decode($formularioFederacao->aci ?? '{}', true) ?: []);
                    $aci += DashboardExecutivoService::parseValorAci(
                        $aciPayload['valor'] ?? $aciPayload['valor_repassado'] ?? 0
                    );
                }
            }

            $resultado[$estadoId] = [
                'n_socios' => $nSocios,
                'n_umps' => $umpsAtivasEstado,
                'n_federacoes' => (int) ($federacoesAtivas[$estadoId] ?? 0),
                'taxa_resposta' => $taxaResposta,
                'aci' => round($aci, 2),
            ];
        }

        return $resultado;
    }

    private static function totalizadorVazio(): array
    {
        return [
            'n_socios' => 0,
            'n_umps' => 0,
            'n_federacoes' => 0,
            'taxa_resposta' => 0,
            'aci' => 0,
        ];
    }
}
