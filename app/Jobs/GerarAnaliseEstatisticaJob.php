<?php

namespace App\Jobs;

use App\Services\Estatistica\EstatisticaService;
use App\Services\EstatisticaInteligente\Enums\NivelEstatisticoEnum;
use App\Services\EstatisticaInteligente\GerarAnaliseService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class GerarAnaliseEstatisticaJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public int $uniqueFor = 120;

    public function __construct(
        public readonly string $nivel,
        public readonly string $instanciaId,
        public readonly ?int $ano = null,
    ) {
    }

    public function uniqueId(): string
    {
        return sprintf(
            'analise:%s:%s:%s',
            $this->nivel,
            $this->instanciaId,
            $this->ano ?? 'vigente'
        );
    }

    public function handle(GerarAnaliseService $service): void
    {
        try {
            $nivel = NivelEstatisticoEnum::from($this->nivel);
            $ano = $this->ano ?? EstatisticaService::getAnoReferencia();
            $service->gerar($nivel, $this->instanciaId, $ano);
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
