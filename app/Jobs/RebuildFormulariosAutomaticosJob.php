<?php

namespace App\Jobs;

use App\Models\FormularioLocal;
use App\Services\Estatistica\EstatisticaService;
use App\Services\Formularios\AtualizarAutomaticamenteFormulariosService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RebuildFormulariosAutomaticosJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 2;

    public int $timeout = 600;

    public int $uniqueFor = 600;

    public function __construct(public readonly ?int $anoReferencia = null)
    {
    }

    public function uniqueId(): string
    {
        return 'rebuild-formularios:' . ($this->anoReferencia ?? 'vigente');
    }

    public function handle(): void
    {
        try {
            $ano = $this->anoReferencia ?? EstatisticaService::getAnoReferencia();

            FormularioLocal::query()
                ->where('ano_referencia', $ano)
                ->whereHas('local')
                ->orderBy('id')
                ->chunkById(50, function ($formularios): void {
                    foreach ($formularios as $formulario) {
                        AtualizarAutomaticamenteFormulariosService::atualizarFederacao($formulario);
                    }
                });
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
