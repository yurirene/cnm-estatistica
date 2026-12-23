<?php

namespace Tests\Feature;

use App\Models\FormularioFederacao;
use App\Models\FormularioSinodal;
use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Schema;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class FormularioFederacaoSinodalUnicoPorAnoTest extends TestCase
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

    public function test_reenvio_do_formulario_federacao_mantem_um_unico_registro_no_ano(): void
    {
        Bus::fake();

        $bundle = $this->createFederacaoUser(['dashboard.formularios-federacoes.apenas-salvar']);
        $payload = $this->payloadFederacao($bundle['federacao']->id);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-federacoes.apenas-salvar'), $payload)
            ->assertRedirect(route('dashboard.formularios-federacoes.index'));

        $payload['programacoes']['social'] = 9;

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-federacoes.apenas-salvar'), $payload)
            ->assertRedirect(route('dashboard.formularios-federacoes.index'));

        $this->assertSame(1, FormularioFederacao::query()
            ->where('federacao_id', $bundle['federacao']->id)
            ->where('ano_referencia', 2026)
            ->count());

        $formulario = FormularioFederacao::query()
            ->where('federacao_id', $bundle['federacao']->id)
            ->where('ano_referencia', 2026)
            ->first();

        $this->assertSame(9, (int) $formulario->programacoes['social']);
    }

    public function test_reenvio_do_formulario_sinodal_mantem_um_unico_registro_no_ano(): void
    {
        Bus::fake();

        $bundle = $this->createSinodalUser(['dashboard.formularios-sinodais.apenas-salvar']);
        $payload = $this->payloadSinodal($bundle['sinodal']->id);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-sinodais.apenas-salvar'), $payload)
            ->assertRedirect(route('dashboard.formularios-sinodais.index'));

        $payload['programacoes']['social'] = 9;

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.formularios-sinodais.apenas-salvar'), $payload)
            ->assertRedirect(route('dashboard.formularios-sinodais.index'));

        $this->assertSame(1, FormularioSinodal::query()
            ->where('sinodal_id', $bundle['sinodal']->id)
            ->where('ano_referencia', 2026)
            ->count());

        $formulario = FormularioSinodal::query()
            ->where('sinodal_id', $bundle['sinodal']->id)
            ->where('ano_referencia', 2026)
            ->first();

        $this->assertSame(9, (int) $formulario->programacoes['social']);
    }

    public function test_banco_impede_dois_formularios_da_mesma_federacao_no_mesmo_ano(): void
    {
        $bundle = $this->createFederacaoUser();

        FormularioFederacao::query()->create([
            'federacao_id' => $bundle['federacao']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);

        $this->expectException(QueryException::class);

        FormularioFederacao::query()->create([
            'federacao_id' => $bundle['federacao']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);
    }

    public function test_banco_impede_dois_formularios_da_mesma_sinodal_no_mesmo_ano(): void
    {
        $bundle = $this->createSinodalUser();

        FormularioSinodal::query()->create([
            'sinodal_id' => $bundle['sinodal']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);

        $this->expectException(QueryException::class);

        FormularioSinodal::query()->create([
            'sinodal_id' => $bundle['sinodal']->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10],
        ]);
    }

    public function test_tabelas_possuem_indice_unico_por_ano_e_instancia(): void
    {
        $this->assertTrue(
            Schema::hasIndex('formularios_federacao_v1', 'formularios_fed_ano_fed_unq'),
            'A tabela formularios_federacao_v1 precisa de índice único por ano e federação.'
        );
        $this->assertTrue(
            Schema::hasIndex('formularios_sinodal_v1', 'formularios_sin_ano_sin_unq'),
            'A tabela formularios_sinodal_v1 precisa de índice único por ano e sinodal.'
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFederacao(string $federacaoId): array
    {
        return [
            'federacao_id' => $federacaoId,
            'estrutura' => [
                'ump_organizada' => 1,
                'ump_nao_organizada' => 0,
                'nro_repasse' => 1,
                'nro_sem_repasse' => 0,
            ],
            'programacoes' => [
                'social' => 2,
                'evangelistico' => 1,
                'espiritual' => 3,
                'recreativo' => 1,
                'oracao' => 2,
            ],
            'organizacao' => [
                'treinamentos_promovidos' => 1,
                'treinamentos_participados_sinodal' => 0,
                'treinamentos_participados_cnm' => 0,
            ],
            'aci' => [
                'repasse' => 'S',
                'valor' => '100,00',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadSinodal(string $sinodalId): array
    {
        return [
            'sinodal_id' => $sinodalId,
            'estrutura' => [
                'ump_organizada' => 1,
                'ump_nao_organizada' => 0,
                'federacao_organizada' => 1,
                'federacao_nao_organizada' => 0,
            ],
            'programacoes' => [
                'social' => 2,
                'evangelistico' => 1,
                'espiritual' => 3,
                'recreativo' => 1,
                'oracao' => 2,
            ],
            'organizacao' => [
                'treinamentos_promovidos' => 1,
                'treinamentos_participados_cnm' => 0,
            ],
            'aci' => [
                'ump_repassaram' => 1,
                'ump_nao_repassaram' => 0,
                'federacao_repassaram' => 1,
                'federacao_nao_repassaram' => 0,
            ],
        ];
    }
}
