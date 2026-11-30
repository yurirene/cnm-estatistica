<?php

namespace App\Jobs;

use App\Models\ComissaoExecutiva\Reuniao;
use App\Services\ComissaoExecutivaService;
use App\Services\Exports\AsyncExportService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GerarZipCeJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly string $reuniaoId,
        public readonly string $tipo,
        public readonly string $token,
    ) {
    }

    public function handle(): void
    {
        try {
            $reuniao = Reuniao::query()->findOrFail($this->reuniaoId);
            $zip = $this->tipo === 'credenciais'
                ? ComissaoExecutivaService::gerarZipCredenciais($reuniao)
                : ComissaoExecutivaService::gerarZipDocumentos($reuniao);

            $relative = AsyncExportService::storeFromPath($this->token, $zip['path'], 'zip');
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
