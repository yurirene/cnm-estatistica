<?php

namespace Tests\Feature\Performance;

use App\Jobs\AtualizarEstatisticaGeralJob;
use App\Jobs\GerarAnaliseEstatisticaJob;
use App\Jobs\RecalcularGamificacaoJob;
use App\Models\Estatistica\EstatisticaGeral;
use App\Models\Parametro;
use App\Services\EstatisticaInteligente\EstatisticaInteligenteHook;
use App\Services\Gamificacao\Enums\NaturezaInstancia;
use App\Services\Gamificacao\GamificacaoHook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class PostSubmitJobsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_gamificacao_hook_dispatches_recalculo_jobs(): void
    {
        Bus::fake([RecalcularGamificacaoJob::class]);

        $sinodal = $this->createSinodal();
        $federacao = $this->createFederacao($sinodal);
        $local = $this->createLocal($federacao);

        GamificacaoHook::aposFormularioLocal($local->id);

        Bus::assertDispatched(RecalcularGamificacaoJob::class, function (RecalcularGamificacaoJob $job) use ($federacao) {
            return $job->natureza === NaturezaInstancia::Federacao->value
                && $job->instanciaId === $federacao->id;
        });

        Bus::assertDispatched(RecalcularGamificacaoJob::class, function (RecalcularGamificacaoJob $job) use ($sinodal) {
            return $job->natureza === NaturezaInstancia::Sinodal->value
                && $job->instanciaId === $sinodal->id;
        });
    }

    public function test_estatistica_inteligente_hook_dispatches_analise_jobs(): void
    {
        Bus::fake([GerarAnaliseEstatisticaJob::class]);

        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['valor' => '2026', 'descricao' => 'Ano']
        );

        $sinodal = $this->createSinodal();
        $federacao = $this->createFederacao($sinodal);
        $local = $this->createLocal($federacao);

        EstatisticaInteligenteHook::aposFormularioLocal($local->id);

        Bus::assertDispatched(GerarAnaliseEstatisticaJob::class);
    }

    public function test_atualizar_estatistica_geral_job_persists_snapshot(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['valor' => '2026', 'descricao' => 'Ano']
        );

        (new AtualizarEstatisticaGeralJob(2026))->handle();

        $this->assertDatabaseHas('estatistica_gerais', [
            'ano_referencia' => 2026,
        ]);

        $this->assertNotNull(EstatisticaGeral::query()->where('ano_referencia', 2026)->first());
    }
}
