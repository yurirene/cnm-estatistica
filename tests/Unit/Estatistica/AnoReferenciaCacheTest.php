<?php

namespace Tests\Unit\Estatistica;

use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AnoReferenciaCacheTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        EstatisticaService::limparCacheParametros();
    }

    protected function tearDown(): void
    {
        EstatisticaService::limparCacheParametros();
        parent::tearDown();
    }

    public function test_get_ano_referencia_consulta_parametro_apenas_uma_vez(): void
    {
        Parametro::query()->create([
            'nome' => 'ano_referencia',
            'descricao' => 'Ano de referência',
            'valor' => '2026',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertSame(2026, EstatisticaService::getAnoReferencia());
        $this->assertSame(2026, EstatisticaService::getAnoReferencia());
        $this->assertSame(2026, EstatisticaService::getAnoReferencia());

        $queriesParametro = collect(DB::getQueryLog())
            ->filter(fn (array $q) => str_contains($q['query'], 'parametros'))
            ->count();

        $this->assertSame(1, $queriesParametro);
    }

    public function test_atualizar_parametro_limpa_cache_do_ano(): void
    {
        $parametro = Parametro::query()->create([
            'nome' => 'ano_referencia',
            'descricao' => 'Ano de referência',
            'valor' => '2025',
        ]);

        $this->assertSame(2025, EstatisticaService::getAnoReferencia());

        EstatisticaService::atualizarParametro([
            'id' => $parametro->id,
            'valor' => '2026',
        ]);

        $this->assertSame(2026, EstatisticaService::getAnoReferencia());
    }

    public function test_get_parametro_valor_memoiza_min_aci(): void
    {
        Parametro::query()->create([
            'nome' => 'min_aci',
            'descricao' => 'Mínimo ACI',
            'valor' => '80',
        ]);

        DB::flushQueryLog();
        DB::enableQueryLog();

        $this->assertSame('80', EstatisticaService::getParametroValor('min_aci'));
        $this->assertSame('80', EstatisticaService::getParametroValor('min_aci'));

        $queriesParametro = collect(DB::getQueryLog())
            ->filter(fn (array $q) => str_contains($q['query'], 'parametros'))
            ->count();

        $this->assertSame(1, $queriesParametro);
    }
}
