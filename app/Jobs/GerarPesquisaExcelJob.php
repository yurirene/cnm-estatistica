<?php

namespace App\Jobs;

use App\Exports\PesquisaExport;
use App\Models\Pesquisas\Pesquisa;
use App\Services\Exports\AsyncExportService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Maatwebsite\Excel\Facades\Excel;

class GerarPesquisaExcelJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 300;

    public function __construct(
        public readonly string $pesquisaId,
        public readonly string $token,
    ) {
    }

    public function handle(): void
    {
        try {
            $pesquisa = Pesquisa::query()->findOrFail($this->pesquisaId);
            $relative = 'exports/' . $this->token . '.xlsx';
            Excel::store(new PesquisaExport($pesquisa), $relative, 'local');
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
