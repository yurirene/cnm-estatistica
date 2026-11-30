<?php

namespace Tests\Feature\Performance;

use App\Jobs\RebuildFormulariosAutomaticosJob;
use App\Models\FormularioLocal;
use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class RebuildFormulariosJobTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_atualizar_todos_os_dados_despacha_job(): void
    {
        Bus::fake([RebuildFormulariosAutomaticosJob::class]);

        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['valor' => '2026', 'descricao' => 'Ano']
        );

        EstatisticaService::atualizarTodosOsDados();

        Bus::assertDispatched(RebuildFormulariosAutomaticosJob::class, function (RebuildFormulariosAutomaticosJob $job) {
            return $job->anoReferencia === 2026;
        });
    }

    public function test_rebuild_job_processa_formularios_em_chunk(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['valor' => '2026', 'descricao' => 'Ano']
        );

        $sinodal = $this->createSinodal();
        $federacao = $this->createFederacao($sinodal);
        $local = $this->createLocal($federacao);

        FormularioLocal::query()->create([
            'local_id' => $local->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10, 'cooperadores' => 0, 'homens' => 5, 'mulheres' => 5],
            'estado_civil' => [],
            'escolaridade' => [],
            'deficiencias' => [],
            'programacoes' => [],
            'aci' => [],
        ]);

        (new RebuildFormulariosAutomaticosJob(2026))->handle();

        $this->assertDatabaseHas('formularios_federacao_v1', [
            'federacao_id' => $federacao->id,
            'ano_referencia' => 2026,
        ]);
    }
}
