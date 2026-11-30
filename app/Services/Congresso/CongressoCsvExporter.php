<?php

namespace App\Services\Congresso;

use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\CongressoNacionalDocumentosInstancias;
use App\Models\CongressoReuniao;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CongressoCsvExporter
{
    /**
     * Exporta todos os delegados (da reunião aberta ou sem reunião) para CSV.
     */
    public function exportDelegadosCsv(): StreamedResponse
    {
        $reuniao = CongressoReuniao::aberta()->first();
        $query = DelegadoCongressoNacional::with(['federacao', 'sinodal.regiao']);

        if ($reuniao) {
            $query->where('reuniao_id', $reuniao->id);
        } else {
            $query->whereNull('reuniao_id');
        }

        $orderPrioridade = 'CASE WHEN credencial = 0 AND pago = 1 THEN 0 WHEN credencial = 1 AND pago = 0 THEN 1 ELSE 2 END ASC';
        $delegados = $query->orderByRaw($orderPrioridade)->orderBy('credencial', 'asc')->get();

        $filename = 'delegados-congresso-nacional-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($delegados) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM para Excel
            fputcsv($out, ['Nome', 'CPF', 'Federação', 'Sinodal', 'Credencial', 'Pago', 'Comissoes', 'Regiao', 'Atualizado em'], ';');
            foreach ($delegados as $d) {
                fputcsv($out, [
                    $d->nome,
                    $d->cpf,
                    $d->federacao->nome ?? '-',
                    $d->sinodal->nome ?? '-',
                    $d->credencial ? 'Sim' : 'Não',
                    $d->pago ? 'Sim' : 'Não',
                    $d->comissoes ? implode(', ', $d->comissoes) : '-',
                    $d->sinodal->regiao->nome ?? '-',
                    $d->updated_at->format('d/m/Y H:i:s'),
                ], ';');
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Exporta a tabela de documentos das instâncias (reunião aberta) para CSV.
     */
    public function exportDocumentosInstanciasCsv(): StreamedResponse
    {
        $reuniao = CongressoReuniao::aberta()->first();
        $reuniaoId = $reuniao?->id;

        $itens = CongressoNacionalDocumentosInstancias::with(['federacao', 'sinodal.regiao'])
            ->where('reuniao_id', $reuniaoId)
            ->orderByRaw('federacao_id IS NULL DESC')
            ->orderBy('sinodal_id')
            ->orderBy('federacao_id')
            ->get();

        $telefonesPorInstancia = $this->telefonesCredenciadosPorInstancia($reuniaoId);

        $filename = 'documentos-instancias-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($itens, $telefonesPorInstancia) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF) . chr(0xBB) . chr(0xBF)); // UTF-8 BOM para Excel
            fputcsv($out, ['Instância', 'Tipo', 'Sinodal', 'Diretoria', 'Estatístico', 'Planejamento', 'Status', 'Região', 'Contatos Credenciados', 'Atualizado em'], ';');
            foreach ($itens as $doc) {
                $nome = $doc->federacao_id
                    ? ($doc->federacao->nome ?? '-')
                    : ($doc->sinodal->nome ?? '-');
                $tipo = $doc->federacao_id ? 'Federação' : 'Sinodal';
                $sinodalNome = $doc->sinodal->nome ?? '-';
                $chave = $doc->sinodal_id . '|' . ($doc->federacao_id ?? '');
                fputcsv($out, [
                    $nome,
                    $tipo,
                    $sinodalNome,
                    $doc->diretoria ? 'Sim' : 'Não',
                    $doc->estatistico ? 'Sim' : 'Não',
                    $doc->planejamento ? 'Sim' : 'Não',
                    $doc->status ? 'Sim' : 'Não',
                    $doc->sinodal->regiao->nome ?? '-',
                    $telefonesPorInstancia[$chave] ?? '',
                    $doc->updated_at->format('d/m/Y H:i:s'),
                ], ';');
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Pré-carrega (1 query) os telefones dos delegados credenciados e pagos da reunião,
     * agrupados por "sinodal_id|federacao_id". Equivale ao accessor telefones_credenciados
     * do model CongressoNacionalDocumentosInstancias, sem N+1.
     *
     * @return array<string, string>
     */
    private function telefonesCredenciadosPorInstancia(?int $reuniaoId): array
    {
        $query = DelegadoCongressoNacional::query()
            ->select('sinodal_id', 'federacao_id', 'telefone')
            ->where('credencial', true)
            ->where('pago', true)
            ->orderBy('id');

        if ($reuniaoId !== null) {
            $query->where('reuniao_id', $reuniaoId);
        } else {
            $query->whereNull('reuniao_id');
        }

        $agrupados = [];
        foreach ($query->get() as $delegado) {
            $chave = $delegado->sinodal_id . '|' . ($delegado->federacao_id ?? '');
            $agrupados[$chave][] = $delegado->telefone;
        }

        return array_map(fn (array $telefones) => implode(', ', $telefones), $agrupados);
    }
}
