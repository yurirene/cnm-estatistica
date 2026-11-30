<?php

namespace Tests\Unit\Estatistica;

use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use App\Services\MapaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class MapaServiceTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    protected function setUp(): void
    {
        parent::setUp();
        EstatisticaService::limparCacheParametros();
        MapaService::limparCache();
    }

    public function test_get_totalizador_agrega_socios_umps_e_aci(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano', 'valor' => '2026']
        );

        $base = $this->seedBaseHierarchia();
        $sinodal = $this->createSinodal($base['regiao']);
        $federacao = $this->createFederacao($sinodal, $base['estado']);
        $localAtivo = $this->createLocal($federacao);
        $this->createLocal($federacao); // sem relatório

        FormularioLocal::query()->create([
            'local_id' => $localAtivo->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 10, 'cooperadores' => 2],
        ]);

        FormularioFederacao::query()->create([
            'federacao_id' => $federacao->id,
            'ano_referencia' => 2026,
            'status' => EstatisticaService::FORMULARIO_ENTREGUE,
            'perfil' => ['ativos' => 12],
            'aci' => ['valor' => '150,50'],
        ]);

        $sigla = 'br-' . strtolower($base['estado']->sigla);
        $totais = MapaService::getTotalizador($sigla, '2026');

        $this->assertSame(12, $totais['n_socios']);
        $this->assertSame(2, $totais['n_umps']);
        $this->assertSame(1, $totais['n_federacoes']);
        $this->assertSame(50.0, $totais['taxa_resposta']);
        $this->assertSame(150.5, $totais['aci']);
    }

    public function test_get_totalizador_memoiza_por_estado_e_ano(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano', 'valor' => '2026']
        );

        $base = $this->seedBaseHierarchia();
        $sigla = 'br-' . strtolower($base['estado']->sigla);

        $primeiro = MapaService::getTotalizador($sigla, '2026');
        $segundo = MapaService::getTotalizador($sigla, '2026');

        $this->assertSame($primeiro, $segundo);
    }
}
