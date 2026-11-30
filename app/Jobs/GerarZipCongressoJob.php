<?php

namespace App\Jobs;

use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\CongressoNacional\DocumentoRecebido;
use App\Models\CongressoReuniao;
use App\Models\Regiao;
use App\Services\ComissaoExecutivaService;
use App\Services\Exports\AsyncExportService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class GerarZipCongressoJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly string $regiaoId,
        public readonly string $token,
    ) {
    }

    public function handle(): void
    {
        try {
            $regiao = Regiao::query()->findOrFail($this->regiaoId);
            $reuniao = CongressoReuniao::aberta()->first();
            $reuniaoId = $reuniao?->id;

            $queryDelegados = DelegadoCongressoNacional::with(['federacao.regiao', 'sinodal.regiao'])
                ->whereNotNull('path_credencial')
                ->where(function ($q) use ($regiao) {
                    $q->whereHas('federacao', fn ($f) => $f->where('regiao_id', $regiao->id))
                        ->orWhereHas('sinodal', fn ($s) => $s->where('regiao_id', $regiao->id));
                });
            $queryDocumentos = DocumentoRecebido::with(['sinodal.regiao'])
                ->whereHas('sinodal', fn ($s) => $s->where('regiao_id', $regiao->id));

            if ($reuniaoId) {
                $queryDelegados->where('reuniao_id', $reuniaoId);
                $queryDocumentos->where('reuniao_id', $reuniaoId);
            } else {
                $queryDelegados->whereNull('reuniao_id');
                $queryDocumentos->whereNull('reuniao_id');
            }

            $dir = storage_path('app/temp');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $zipPath = $dir . '/arquivos-reuniao-export-' . $this->token . '.zip';

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Não foi possível criar o arquivo ZIP.');
            }

            $nomesUsados = [];
            $totalArquivos = 0;

            foreach ($queryDelegados->get() as $delegado) {
                $rawPath = $delegado->getRawOriginal('path_credencial');
                if (! $rawPath || ! Storage::exists($rawPath)) {
                    continue;
                }
                $regiaoNome = $delegado->federacao?->regiao?->nome ?? $delegado->sinodal?->regiao?->nome ?? 'sem_regiao';
                $siglaUnidade = $delegado->federacao?->sigla ?? $delegado->sinodal?->sigla ?? 'sem_sigla';
                $nomeDelegado = $delegado->nome ?? 'sem_nome';
                $ext = pathinfo($rawPath, PATHINFO_EXTENSION);
                $base = 'credencial_' . ComissaoExecutivaService::slugParaArquivo($regiaoNome)
                    . '_' . ComissaoExecutivaService::slugParaArquivo($siglaUnidade)
                    . '_' . ComissaoExecutivaService::slugParaArquivo($nomeDelegado);
                $nomeArquivo = ComissaoExecutivaService::nomeUnicoNoZip($base . '.' . $ext, $nomesUsados);
                $zip->addFile(Storage::path($rawPath), $nomeArquivo);
                $zip->setCompressionName($nomeArquivo, ZipArchive::CM_DEFLATE, 9);
                $totalArquivos++;
            }

            foreach ($queryDocumentos->get() as $documento) {
                $rawPath = $documento->getRawOriginal('path');
                if (! $rawPath || ! Storage::exists($rawPath)) {
                    continue;
                }
                $regiaoNome = $documento->sinodal?->regiao?->nome ?? 'sem_regiao';
                $siglaUnidade = $documento->sinodal?->sigla ?? 'sem_sigla';
                $titulo = $documento->titulo ?? 'sem_titulo';
                $ext = pathinfo($rawPath, PATHINFO_EXTENSION);
                $base = 'doc_' . ComissaoExecutivaService::slugParaArquivo($regiaoNome)
                    . '_' . ComissaoExecutivaService::slugParaArquivo($siglaUnidade)
                    . '_' . ComissaoExecutivaService::slugParaArquivo($titulo);
                $nomeArquivo = ComissaoExecutivaService::nomeUnicoNoZip($base . '.' . $ext, $nomesUsados);
                $zip->addFile(Storage::path($rawPath), $nomeArquivo);
                $zip->setCompressionName($nomeArquivo, ZipArchive::CM_DEFLATE, 9);
                $totalArquivos++;
            }

            $zip->close();

            if ($totalArquivos === 0) {
                @unlink($zipPath);
                AsyncExportService::markFailed($this->token, 'Nenhum arquivo encontrado para a região ' . $regiao->nome . '.');

                return;
            }

            $relative = AsyncExportService::storeFromPath($this->token, $zipPath, 'zip');
            AsyncExportService::markReady($this->token, $relative);
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
            AsyncExportService::markFailed($this->token, $th->getMessage());
            throw $th;
        }
    }
}
