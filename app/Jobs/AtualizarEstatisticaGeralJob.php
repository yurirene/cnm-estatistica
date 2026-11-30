<?php

namespace App\Jobs;

use App\Services\Estatistica\EstatisticaService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class AtualizarEstatisticaGeralJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public int $uniqueFor = 120;

    public function __construct(public readonly ?int $anoReferencia = null)
    {
    }

    public function uniqueId(): string
    {
        return 'estatistica-geral:' . ($this->anoReferencia ?? 'vigente');
    }

    public function handle(): void
    {
        try {
            EstatisticaService::atualizarRelatorioGeral();
        } catch (\Throwable $th) {
            LogErroService::registrar([
                'message' => $th->getMessage(),
                'line' => $th->getLine(),
                'file' => $th->getFile(),
            ]);
            throw $th;
        }
    }
}
