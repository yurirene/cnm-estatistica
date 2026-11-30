<?php

namespace App\Services\Congresso;

use App\Helpers\FormHelper;
use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\FormularioFederacao;
use App\Models\FormularioSinodal;
use App\Services\Estatistica\EstatisticaService;
use App\Services\Instancias\DiretoriaService;
use App\Services\LogErroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class CongressoRelatorioEstatisticoExporter
{
    public function export(DelegadoCongressoNacional $delegado): Response|RedirectResponse
    {
        try {
            $tipo = $delegado->federacao_id
                ? DiretoriaService::TIPO_DIRETORIA_FEDERACAO
                : DiretoriaService::TIPO_DIRETORIA_SINODAL;
            $instancia = $delegado->federacao ?? $delegado->sinodal;
            $instanciaId = $delegado->federacao_id ?? $delegado->sinodal_id;
            $anoCorrente = EstatisticaService::getAnoReferencia();

            if ($tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL) {
                $formulario = FormularioSinodal::where('sinodal_id', $instanciaId)
                    ->where('ano_referencia', $anoCorrente)
                    ->first();
            } else {
                $formulario = FormularioFederacao::where('federacao_id', $instanciaId)
                    ->where('ano_referencia', $anoCorrente)
                    ->first();
            }

            if (! $formulario) {
                return redirect()->back()->with([
                    'mensagem' => [
                        'status' => false,
                        'texto' => "Não existe formulário estatístico para o ano corrente ({$anoCorrente}). Preencha o formulário antes de exportar.",
                    ],
                ]);
            }

            $formulario->load($tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL ? 'sinodal.regiao' : 'federacao.estado');
            $perfil = $formulario->perfil ?? [];
            $escolaridade = $formulario->escolaridade ?? [];
            $estadoCivil = $formulario->estado_civil ?? [];
            $programacoes = $formulario->programacoes ?? [];
            $estrutura = $formulario->estrutura ?? [];

            $dadosDiretoria = DiretoriaService::getDiretoriaTabela((string) $instanciaId, $tipo);
            $nomePresidente = $dadosDiretoria['cargos']['Presidente']['nome'] ?? '';

            $estado = $tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL
                ? (optional($instancia->regiao)->nome ?? '')
                : (optional($instancia->estado)->nome ?? '');

            $umpsOrg = $estrutura['ump_organizada'] ?? '0';
            $umpsNaoOrg = $estrutura['ump_nao_organizada'] ?? '0';
            $fedOrg = $tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL
                ? ($estrutura['federacao_organizada'] ?? '0')
                : '1';
            $fedNaoOrg = $tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL
                ? ($estrutura['federacao_nao_organizada'] ?? '0')
                : '0';

            $replacements = [
                '{ano_referencia}' => (string) $formulario->ano_referencia,
                '{numero_documento}' => '001',
                '{ano}' => now()->format('Y'),
                '{ativos}' => (string) ($perfil['ativos'] ?? '0'),
                '{cooperadores}' => (string) ($perfil['cooperadores'] ?? '0'),
                '{menores_19}' => (string) ($perfil['menor19'] ?? '0'),
                '{entre_19_23}' => (string) ($perfil['de19a23'] ?? '0'),
                '{entre_24_29}' => (string) ($perfil['de24a29'] ?? '0'),
                '{entre_30_35}' => (string) ($perfil['de30a35'] ?? '0'),
                '{homens}' => (string) ($perfil['homens'] ?? '0'),
                '{mulheres}' => (string) ($perfil['mulheres'] ?? '0'),
                '{fundamental}' => (string) ($escolaridade['fundamental'] ?? '0'),
                '{medio}' => (string) ($escolaridade['medio'] ?? '0'),
                '{tecnico}' => (string) ($escolaridade['tecnico'] ?? '0'),
                '{superior}' => (string) ($escolaridade['superior'] ?? '0'),
                '{pos}' => (string) ($escolaridade['pos'] ?? '0'),
                '{solteiros}' => (string) ($estadoCivil['solteiros'] ?? '0'),
                '{casados}' => (string) ($estadoCivil['casados'] ?? '0'),
                '{divorciados}' => (string) ($estadoCivil['divorciados'] ?? '0'),
                '{viuvos}' => (string) ($estadoCivil['viuvos'] ?? '0'),
                '{com_filhos}' => (string) ($estadoCivil['filhos'] ?? '0'),
                '{social}' => (string) ($programacoes['social'] ?? '0'),
                '{evangelistico}' => (string) ($programacoes['evangelistico'] ?? '0'),
                '{espiritual}' => (string) ($programacoes['espiritual'] ?? '0'),
                '{recreativo}' => (string) ($programacoes['recreativo'] ?? '0'),
                '{oracao}' => (string) ($programacoes['oracao'] ?? '0'),
                '{umps_org}' => (string) $umpsOrg,
                '{umps_nao_org}' => (string) $umpsNaoOrg,
                '{fed_org}' => (string) $fedOrg,
                '{fed_nao_org}' => (string) $fedNaoOrg,
                '{nome_presidente}' => $nomePresidente,
                '{cidade}' => '',
                '{estado}' => $estado,
                '{data_emissao}' => $formulario->updated_at->format('d/m/Y'),
                'status_entrega' => FormHelper::statusFormatado($formulario->status, 'Entregue', 'Pendente'),
                '{nome_instancia}' => $instancia->nome ?? '',
            ];

            $templatePath = resource_path('templates/estatistico.html');
            if (! is_readable($templatePath)) {
                return redirect()->back()->with([
                    'mensagem' => ['status' => false, 'texto' => 'Template do relatório estatístico não encontrado.'],
                ]);
            }

            $html = file_get_contents($templatePath);
            $html = str_replace(array_keys($replacements), array_values($replacements), $html);

            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('A4', 'portrait');
            $nomeArquivo = 'relatorio-estatistico-'
                . ($tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL ? 'sinodal' : 'federacao')
                . '-' . $anoCorrente . '-' . now()->format('Y-m-d-His') . '.pdf';

            if (request()->boolean('exibir')) {
                return $pdf->stream($nomeArquivo, ['Attachment' => false]);
            }

            return $pdf->download($nomeArquivo);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);

            return redirect()->back()->with([
                'mensagem' => [
                    'status' => false,
                    'texto' => 'Erro ao exportar relatório estatístico.',
                ],
            ]);
        }
    }
}
