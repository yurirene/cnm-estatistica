<?php

namespace App\Services\Congresso;

use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Services\Instancias\DiretoriaService;
use App\Services\LogErroService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;

class CongressoDiretoriaExporter
{
    /**
     * Exporta a diretoria (sinodal ou federação) em PDF conforme o tipo do delegado,
     * usando o template resources/templates/diretoria.html.
     */
    public function export(DelegadoCongressoNacional $delegado): Response|RedirectResponse
    {
        try {
            $tipo = $delegado->federacao_id
                ? DiretoriaService::TIPO_DIRETORIA_FEDERACAO
                : DiretoriaService::TIPO_DIRETORIA_SINODAL;
            $instancia = $delegado->federacao ?? $delegado->sinodal;
            $instanciaId = $delegado->federacao_id ?? $delegado->sinodal_id;
            $diretoria = DiretoriaService::getDiretoria($tipo, $instanciaId);
            if (! $diretoria) {
                return redirect()->back()->with([
                    'mensagem' => ['status' => false, 'texto' => 'Diretoria não encontrada para esta instância.'],
                ]);
            }

            $dados = DiretoriaService::getDiretoriaTabela($instanciaId, $tipo);
            $cargos = $dados['cargos'] ?? [];

            $labelSecretarioCausas = $tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL
                ? 'Secretário Sinodal'
                : 'Secretário Presbiterial';

            $replacements = [
                '{numero_oficio}' => '001',
                '{ano}' => now()->format('Y'),
                '{nome_instancia}' => $instancia->nome ?? '',
                '{nome_presidente}' => $cargos['Presidente']['nome'] ?? '',
                '{tel_presidente}' => $cargos['Presidente']['contato'] ?? '',
                '{nome_vice}' => $cargos['Vice-Presidente']['nome'] ?? '',
                '{tel_vice}' => $cargos['Vice-Presidente']['contato'] ?? '',
                '{nome_secretario_executivo}' => $cargos['Secretário-Executivo']['nome'] ?? '',
                '{tel_secretario_executivo}' => $cargos['Secretário-Executivo']['contato'] ?? '',
                '{nome_primeiro_secretario}' => $cargos['Primeiro(a) Secretário(a)']['nome'] ?? '',
                '{tel_primeiro_secretario}' => $cargos['Primeiro(a) Secretário(a)']['contato'] ?? '',
                '{nome_segundo_secretario}' => $cargos['Segundo(a) Secretário(a)']['nome'] ?? '',
                '{tel_segundo_secretario}' => $cargos['Segundo(a) Secretário(a)']['contato'] ?? '',
                '{nome_tesoureiro}' => $cargos['Tesoureiro(a)']['nome'] ?? '',
                '{tel_tesoureiro}' => $cargos['Tesoureiro(a)']['contato'] ?? '',
                '{nome_secretario_causas}' => $cargos[$labelSecretarioCausas]['nome'] ?? '',
                '{tel_secretario_causas}' => $cargos[$labelSecretarioCausas]['contato'] ?? '',
                '{data_atualizacao}' => $dados['atualizacao'] ?? now()->format('d/m/Y'),
            ];

            $estado = optional($instancia->estado ?? null)->nome
                ?? optional($instancia->regiao ?? null)->nome
                ?? '';
            $replacements['{cidade}'] = '';
            $replacements['{estado}'] = $estado;

            $templatePath = resource_path('templates/diretoria.html');
            if (! is_readable($templatePath)) {
                return redirect()->back()->with([
                    'mensagem' => ['status' => false, 'texto' => 'Template de diretoria não encontrado.'],
                ]);
            }

            $html = file_get_contents($templatePath);
            $html = str_replace(array_keys($replacements), array_values($replacements), $html);

            $pdf = Pdf::loadHTML($html);
            $pdf->setPaper('A4', 'portrait');
            $nomeArquivo = 'diretoria-'
                . ($tipo === DiretoriaService::TIPO_DIRETORIA_SINODAL ? 'sinodal' : 'federacao')
                . '-' . now()->format('Y-m-d-His') . '.pdf';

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
                    'texto' => 'Erro ao exportar diretoria.',
                ],
            ]);
        }
    }
}
