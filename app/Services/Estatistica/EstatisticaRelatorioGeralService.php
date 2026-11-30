<?php

namespace App\Services\Estatistica;

use App\Models\Estatistica\EstatisticaGeral;
use App\Models\Federacao;
use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\FormularioSinodal;
use App\Models\Local;
use App\Models\Sinodal;
use App\Services\Formularios\CamposFormularioService;

class EstatisticaRelatorioGeralService
{
    /**
     * Função para atualizar o relatório geral do ano vigente
     *
     * @return void
     */
    public static function atualizarRelatorioGeral()
    {

        $anoReferencia = EstatisticaParametrosService::getAnoReferencia();
        $totalizador = self::getDadosRelatorioGeral($anoReferencia);
        EstatisticaGeral::updateOrCreate(
            [
                'ano_referencia' => $anoReferencia,
            ],
            [
                'perfil' => $totalizador['perfil'],
                'estado_civil' => $totalizador['estado_civil'],
                'escolaridade' => $totalizador['escolaridade'],
                'deficiencias' => $totalizador['deficiencias'],
                'discipulado' => $totalizador['discipulado'],
                'programacoes_locais' => $totalizador['programacoes']['locais'],
                'programacoes_federacoes' => $totalizador['programacoes']['federacoes'],
                'programacoes_sinodais' => $totalizador['programacoes']['sinodais'],
                'aci' => $totalizador['aci'],
                'estrutura' => $totalizador['estrutura'],
                'abrangencia' => $totalizador['abrangencia'],
                'qualidade' => $totalizador['qualidade']
            ]
        );
    }

    /**
     * Função que retorna os dados estatísticos gerais, independente de entrega
     *
     * @param int $anoReferencia
     * @param int $regiaoId
     * @return array
     */
    public static function getDadosRelatorioGeral(
        int $anoReferencia,
        $regiaoId = null
    ): array {
        try {
            $formularios_locais = FormularioLocal::where('ano_referencia', $anoReferencia)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->whereHas('local', function ($q) use ($regiaoId) {
                        return $q->where('regiao_id', $regiaoId);
                    });
                })
                ->get();
            $totalizador = [];

            $totalizador = [
                'aci' => [
                    'locais' => 0,
                    'locais_nao' => 0,
                    'federacoes' => 0,
                    'federacoes_nao' => 0,
                    'sinodais' => 0,
                    'sinodais_nao' => 0
                ],
                'perfil' => [
                    'ativos' => 0,
                    'cooperadores' => 0,
                    'homens' => 0,
                    'mulheres' => 0,
                    'menor19' => 0,
                    'de19a23' => 0,
                    'de24a29' => 0,
                    'de30a35' => 0
                ],
                'escolaridade' => [
                    'fundamental' => 0,
                    'medio' => 0,
                    'tecnico' => 0,
                    'superior' => 0,
                    'pos' => 0
                ],
                'estado_civil' => [
                    'solteiros' => 0,
                    'casados' => 0,
                    'divorciados' => 0,
                    'viuvos' => 0,
                    'filhos' => 0,
                ],
                'deficiencias' => [
                    'surdos' => 0,
                    'auditiva' => 0,
                    'cegos' => 0,
                    'baixa_visao' => 0,
                    'fisica_inferior' => 0,
                    'fisica_superior' => 0,
                    'neurologico' => 0,
                    'intelectual' => 0,
                ],
                'discipulado' => CamposFormularioService::discipuladoZerado(),
                'programacoes' => [
                    'sinodais' => [
                        'social' => 0,
                        'oracao' => 0,
                        'evangelistico' => 0,
                        'espiritual' => 0,
                        'recreativo' => 0,
                    ],
                    'federacoes' => [
                        'social' => 0,
                        'oracao' => 0,
                        'evangelistico' => 0,
                        'espiritual' => 0,
                        'recreativo' => 0,
                    ],
                    'locais' => [
                        'social' => 0,
                        'oracao' => 0,
                        'evangelistico' => 0,
                        'espiritual' => 0,
                        'recreativo' => 0,
                    ]
                ]
            ];

            foreach ($formularios_locais as $formulario) {
                $totalizador['aci']['locais'] += (
                    isset($formulario->aci['valor']) && $formulario->aci['repasse'] == 'S'
                        ? 1
                        : 0
                );
                $totalizador['aci']['locais_nao'] += (
                    isset($formulario->aci['valor']) && $formulario->aci['repasse'] == 'N'
                        ? 1
                        : 0
                );
                $totalizador['perfil']['ativos'] += (
                    isset($formulario->perfil['ativos'])
                        ? intval($formulario->perfil['ativos'])
                        : 0
                );
                $totalizador['perfil']['cooperadores'] += (
                    isset($formulario->perfil['cooperadores'])
                        ? intval($formulario->perfil['cooperadores'])
                        : 0
                );
                $totalizador['perfil']['homens'] += (
                    isset($formulario->perfil['homens'])
                        ? intval($formulario->perfil['homens'])
                        : 0
                );
                $totalizador['perfil']['mulheres'] += (
                    isset($formulario->perfil['mulheres'])
                        ? intval($formulario->perfil['mulheres'])
                        : 0
                );
                $totalizador['perfil']['menor19'] += (
                    isset($formulario->perfil['menor19'])
                        ? intval($formulario->perfil['menor19'])
                        : 0
                );
                $totalizador['perfil']['de19a23'] += (
                    isset($formulario->perfil['de19a23'])
                        ? intval($formulario->perfil['de19a23'])
                        : 0
                );
                $totalizador['perfil']['de24a29'] += (
                    isset($formulario->perfil['de24a29'])
                        ? intval($formulario->perfil['de24a29'])
                        : 0
                );
                $totalizador['perfil']['de30a35'] += (
                    isset($formulario->perfil['de30a35'])
                        ? intval($formulario->perfil['de30a35'])
                        : 0
                );

                $totalizador['escolaridade']['fundamental'] += (
                    isset($formulario->escolaridade['fundamental'])
                        ? intval($formulario->escolaridade['fundamental'])
                        : 0
                );
                $totalizador['escolaridade']['medio'] += (
                    isset($formulario->escolaridade['medio'])
                        ? intval($formulario->escolaridade['medio'])
                        : 0
                );
                $totalizador['escolaridade']['tecnico'] += (
                    isset($formulario->escolaridade['tecnico'])
                        ? intval($formulario->escolaridade['tecnico'])
                        : 0
                );
                $totalizador['escolaridade']['superior'] += (
                    isset($formulario->escolaridade['superior'])
                        ? intval($formulario->escolaridade['superior'])
                        : 0
                );
                $totalizador['escolaridade']['pos'] += (
                    isset($formulario->escolaridade['pos'])
                        ? intval($formulario->escolaridade['pos'])
                        : 0
                );

                $totalizador['estado_civil']['solteiros'] += (
                    isset($formulario->estado_civil['solteiros'])
                        ? intval($formulario->estado_civil['solteiros'])
                        : 0
                );
                $totalizador['estado_civil']['casados'] += (
                    isset($formulario->estado_civil['casados'])
                        ? intval($formulario->estado_civil['casados'])
                        : 0
                );
                $totalizador['estado_civil']['divorciados'] += (
                    isset($formulario->estado_civil['divorciados'])
                        ? intval($formulario->estado_civil['divorciados'])
                        : 0
                );
                $totalizador['estado_civil']['viuvos'] += (
                    isset($formulario->estado_civil['viuvos'])
                        ? intval($formulario->estado_civil['viuvos'])
                        : 0
                );
                $totalizador['estado_civil']['filhos'] += (
                    isset($formulario->estado_civil['filhos'])
                        ? intval($formulario->estado_civil['filhos'])
                        : 0
                );

                $totalizador['deficiencias']['surdos'] += (
                    isset($formulario->deficiencias['surdos'])
                        ? intval($formulario->deficiencias['surdos'])
                        : 0
                );
                $totalizador['deficiencias']['auditiva'] += (
                    isset($formulario->deficiencias['auditiva'])
                        ? intval($formulario->deficiencias['auditiva'])
                        : 0
                );
                $totalizador['deficiencias']['cegos'] += (
                    isset($formulario->deficiencias['cegos'])
                        ? intval($formulario->deficiencias['cegos'])
                        : 0
                );
                $totalizador['deficiencias']['baixa_visao'] += (
                    isset($formulario->deficiencias['baixa_visao'])
                        ? intval($formulario->deficiencias['baixa_visao'])
                        : 0
                );
                $totalizador['deficiencias']['fisica_inferior'] += (
                    isset($formulario->deficiencias['fisica_inferior'])
                        ? intval($formulario->deficiencias['fisica_inferior'])
                        : 0
                );
                $totalizador['deficiencias']['fisica_superior'] += (
                    isset($formulario->deficiencias['fisica_superior'])
                        ? intval($formulario->deficiencias['fisica_superior'])
                        : 0
                );
                $totalizador['deficiencias']['neurologico'] += (
                    isset($formulario->deficiencias['neurologico'])
                        ? intval($formulario->deficiencias['neurologico'])
                        : 0
                );
                $totalizador['deficiencias']['intelectual'] += (
                    isset($formulario->deficiencias['intelectual'])
                        ? intval($formulario->deficiencias['intelectual'])
                        : 0
                );

                $totalizador['programacoes']['locais']['social'] += (
                    isset($formulario->programacoes['social'])
                        ? intval($formulario->programacoes['social'])
                        : 0
                );
                $totalizador['programacoes']['locais']['oracao'] += (
                    isset($formulario->programacoes['oracao'])
                        ? intval($formulario->programacoes['oracao'])
                        : 0
                );
                $totalizador['programacoes']['locais']['evangelistico'] += (
                    isset($formulario->programacoes['evangelistico'])
                        ? intval($formulario->programacoes['evangelistico'])
                        : 0
                );
                $totalizador['programacoes']['locais']['espiritual'] += (
                    isset($formulario->programacoes['espiritual'])
                        ? intval($formulario->programacoes['espiritual'])
                        : 0
                );
                $totalizador['programacoes']['locais']['recreativo'] += (
                    isset($formulario->programacoes['recreativo'])
                        ? intval($formulario->programacoes['recreativo'])
                        : 0
                );
                $totalizador['discipulado'] = CamposFormularioService::somarDiscipulado(
                    $totalizador['discipulado'],
                    $formulario
                );
            }

            $formularios_federacoes = FormularioFederacao::where('ano_referencia', $anoReferencia)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->whereHas('federacao', function ($q) use ($regiaoId) {
                        return $q->where('regiao_id', $regiaoId);
                    });
                })
                ->get();

            foreach ($formularios_federacoes as $formulario) {
                $totalizador['aci']['federacoes'] += (
                    isset($formulario->aci['repasse']) && $formulario->aci['repasse'] == 'S'
                        ? 1
                        : 0
                );
                $totalizador['aci']['federacoes_nao'] += (
                    isset($formulario->aci['repasse']) && $formulario->aci['repasse'] == 'N'
                    ? 1
                    : 0
                );
                $totalizador['programacoes']['federacoes']['social'] += (
                    isset($formulario->programacoes['social'])
                        ? intval($formulario->programacoes['social'])
                        : 0
                    );
                $totalizador['programacoes']['federacoes']['oracao'] += (
                    isset($formulario->programacoes['oracao'])
                        ? intval($formulario->programacoes['oracao'])
                        : 0
                    );
                $totalizador['programacoes']['federacoes']['evangelistico'] += (
                    isset($formulario->programacoes['evangelistico'])
                        ? intval($formulario->programacoes['evangelistico'])
                        : 0
                    );
                $totalizador['programacoes']['federacoes']['espiritual'] += (
                    isset($formulario->programacoes['espiritual'])
                        ? intval($formulario->programacoes['espiritual'])
                        : 0
                );
                $totalizador['programacoes']['federacoes']['recreativo'] += (
                    isset($formulario->programacoes['recreativo'])
                        ? intval($formulario->programacoes['recreativo'])
                        : 0
                );
            }


            $formularios_sinodais = FormularioSinodal::where('ano_referencia', $anoReferencia)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->whereHas('sinodal', function ($q) use ($regiaoId) {
                        return $q->where('regiao_id', $regiaoId);
                    });
                })
                ->get();

            foreach ($formularios_sinodais as $formulario) {
                $totalizador['aci']['sinodais'] += (
                    isset($formulario->aci['repasse']) && $formulario->aci['repasse'] == 'S'
                        ? 1
                        : 0
                );
                $totalizador['aci']['sinodais_nao'] += (
                    isset($formulario->aci['repasse']) && $formulario->aci['repasse'] == 'N'
                        ? 1
                        : 0
                );
                $totalizador['programacoes']['sinodais']['social'] += (
                    isset($formulario->programacoes['social'])
                        ? intval($formulario->programacoes['social'])
                        : 0
                );
                $totalizador['programacoes']['sinodais']['oracao'] += (
                    isset($formulario->programacoes['oracao'])
                        ? intval($formulario->programacoes['oracao'])
                        : 0
                );
                $totalizador['programacoes']['sinodais']['evangelistico'] += (
                    isset($formulario->programacoes['evangelistico'])
                        ? intval($formulario->programacoes['evangelistico'])
                        : 0
                );
                $totalizador['programacoes']['sinodais']['espiritual'] += (
                    isset($formulario->programacoes['espiritual'])
                        ? intval($formulario->programacoes['espiritual'])
                        : 0
                );
                $totalizador['programacoes']['sinodais']['recreativo'] += (
                    isset($formulario->programacoes['recreativo'])
                        ? intval($formulario->programacoes['recreativo'])
                        : 0
                );
            }

            $totalizador['estrutura']['umps_organizadas'] = Local::where('status', true)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->where('regiao_id', $regiaoId);
                })
                ->count();
            $totalizador['estrutura']['federacoes_organizadas'] = Federacao::where('status', true)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->where('regiao_id', $regiaoId);
                })
                ->count();
            $totalizador['estrutura']['sinodais_organizadas'] = Sinodal::where('status', true)
                ->when(!is_null($regiaoId), function ($sql) use ($regiaoId) {
                    return $sql->where('regiao_id', $regiaoId);
                })
                ->count();

            $totalizador['abrangencia']['sinodais'] = [
                'respondido' => $formularios_sinodais->count(),
                'total' => $totalizador['estrutura']['sinodais_organizadas']
            ];

            $totalizador['abrangencia']['federacoes'] = [
                'respondido' => $formularios_federacoes->count(),
                'total' => $totalizador['estrutura']['federacoes_organizadas']
            ];

            $totalizador['abrangencia']['locais'] = [
                'respondido' => $formularios_locais->count(),
                'total' => $totalizador['estrutura']['umps_organizadas']
            ];

            $totalizador['qualidade'] = $totalizador['estrutura']['umps_organizadas'] > 0
                ? (($formularios_locais->count() * 100) / $totalizador['estrutura']['umps_organizadas'])
                : 0;

            return $totalizador;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
