<?php

namespace App\Jobs;

use App\Services\Gamificacao\Enums\NaturezaInstancia;
use App\Services\Gamificacao\Enums\OrigemAuditoria;
use App\Services\Gamificacao\GamificacaoAtualizacaoService;
use App\Services\LogErroService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecalcularGamificacaoJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public int $uniqueFor = 120;

    public function __construct(
        public readonly string $natureza,
        public readonly string $instanciaId,
        public readonly ?int $ano = null,
        public readonly string $origem = 'formulario',
    ) {
    }

    public function uniqueId(): string
    {
        return sprintf(
            'gamificacao:%s:%s:%s',
            $this->natureza,
            $this->instanciaId,
            $this->ano ?? 'vigente'
        );
    }

    public function handle(GamificacaoAtualizacaoService $atualizacao): void
    {
        try {
            $origem = OrigemAuditoria::tryFrom($this->origem) ?? OrigemAuditoria::Formulario;

            if ($this->natureza === NaturezaInstancia::Sinodal->value) {
                $atualizacao->recalcularSinodal($this->instanciaId, $this->ano, $origem);
                return;
            }

            if ($this->natureza === NaturezaInstancia::Federacao->value) {
                $atualizacao->recalcularFederacao($this->instanciaId, $this->ano, $origem);
                return;
            }

            throw new \InvalidArgumentException('Natureza de gamificação inválida: ' . $this->natureza);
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
