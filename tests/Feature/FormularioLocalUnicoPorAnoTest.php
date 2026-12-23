<?php

namespace Tests\Feature;

use App\Models\FormularioLocal;
use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class FormularioLocalUnicoPorAnoTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    protected function setUp(): void
    {
        parent::setUp();

        EstatisticaService::limparCacheParametros();

        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano de referência estatístico', 'valor' => '2026']
        );
        Parametro::query()->updateOrCreate(
            ['nome' => 'coleta_dados'],
            ['descricao' => 'Coleta de Dados', 'valor' => 'SIM']
        );
    }

    public function test_reenvio_do_formulario_local_mantem_um_unico_registro_no_ano(): void
    {
        Bus::fake();

        $bundle = $this->createLocalUser(['dashboard.formularios-locais.store']);
        $payload = $this->payload($bundle['local']->id);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-locais.store'), $payload)
            ->assertRedirect(route('dashboard.formularios-locais.index'));

        $payload['programacoes']['social'] = 9;

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-locais.store'), $payload)
            ->assertRedirect(route('dashboard.formularios-locais.index'));

        $this->assertSame(1, FormularioLocal::query()
            ->where('local_id', $bundle['local']->id)
            ->where('ano_referencia', 2026)
            ->count());

        $formulario = FormularioLocal::query()
            ->where('local_id', $bundle['local']->id)
            ->where('ano_referencia', 2026)
            ->first();

        $this->assertSame(9, (int) $formulario->programacoes['social']);
    }

    public function test_banco_impede_dois_formularios_da_mesma_ump_no_mesmo_ano(): void
    {
        $bundle = $this->createLocalUser();

        FormularioLocal::query()->create([
            'local_id' => $bundle['local']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);

        $this->expectException(QueryException::class);

        FormularioLocal::query()->create([
            'local_id' => $bundle['local']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);
    }

    public function test_tabela_possui_indice_unico_por_ano_e_local(): void
    {
        $this->assertTrue(
            Schema::hasIndex('formularios_local_v1', 'formularios_local_ano_local_unq'),
            'A tabela formularios_local_v1 precisa de índice único por ano e UMP local.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(string $localId): array
    {
        return [
            'local_id' => $localId,
            'perfil' => [
                'ativos' => 26,
                'cooperadores' => 2,
                'menor19' => 13,
                'de19a23' => 11,
                'de24a29' => 0,
                'de30a35' => 4,
                'homens' => 13,
                'mulheres' => 15,
            ],
            'estado_civil' => [
                'solteiros' => 20,
                'casados' => 8,
                'divorciados' => 0,
                'viuvos' => 0,
                'filhos' => 7,
            ],
            'escolaridade' => [
                'fundamental' => 0,
                'medio' => 16,
                'tecnico' => 0,
                'superior' => 10,
                'pos' => 2,
            ],
            'deficiencias' => [
                'surdos' => 0,
                'auditiva' => 0,
                'cegos' => 0,
                'baixa_visao' => 0,
                'fisica_inferior' => 0,
                'fisica_superior' => 0,
                'neurologico' => 0,
                'intelectual' => 0,
                'outras' => null,
            ],
            'programacoes' => [
                'social' => 2,
                'evangelistico' => 5,
                'espiritual' => 20,
                'recreativo' => 4,
                'oracao' => 12,
            ],
            'discipulado' => [
                'trilha_cnm' => 0,
                'discipulando_cnm' => 0,
                'discipulando_outro' => 0,
                'sendo_discipulados' => 26,
            ],
            'organizacao' => [
                'treinamentos_participados_federacao' => 0,
                'treinamentos_participados_sinodal' => 0,
                'treinamentos_participados_cnm' => 0,
            ],
            'aci' => [
                'repasse' => 'S',
                'valor' => '832,00',
            ],
        ];
    }
}
