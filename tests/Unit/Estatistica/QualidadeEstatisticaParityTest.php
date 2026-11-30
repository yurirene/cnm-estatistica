<?php

namespace Tests\Unit\Estatistica;

use App\Models\Estatistica\Ranking;
use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\FormularioSinodal;
use App\Models\Parametro;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class QualidadeEstatisticaParityTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    protected function setUp(): void
    {
        parent::setUp();
        EstatisticaService::limparCacheParametros();
    }

    public function test_get_dados_qualidade_bate_com_helpers_unitarios(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano', 'valor' => '2026']
        );

        $base = $this->seedBaseHierarchia();
        $sinodalA = $this->createSinodal($base['regiao'], [
            'nome' => 'Sinodal Alfa Mocidade',
            'sigla' => 'SAA',
        ]);
        $sinodalB = $this->createSinodal($base['regiao'], [
            'nome' => 'Sinodal Beta',
            'sigla' => 'SBB',
            'status' => false,
        ]);

        $fedAtiva = $this->createFederacao($sinodalA, $base['estado'], ['sigla' => 'FAA']);
        $fedInativa = $this->createFederacao($sinodalA, $base['estado'], [
            'sigla' => 'FIN',
            'status' => false,
        ]);
        $fedSemRelatorio = $this->createFederacao($sinodalA, $base['estado'], ['sigla' => 'FSR']);

        $localComRelatorio = $this->createLocal($fedAtiva, ['nome' => 'Local Com Relatorio']);
        $localSemRelatorio = $this->createLocal($fedAtiva, ['nome' => 'Local Sem Relatorio']);
        $this->createLocal($fedInativa, ['nome' => 'Local Fed Inativa']);
        $localFedSem = $this->createLocal($fedSemRelatorio, ['nome' => 'Local Fed Sem']);

        FormularioSinodal::query()->create([
            'sinodal_id' => $sinodalA->id,
            'ano_referencia' => 2026,
            'status' => EstatisticaService::FORMULARIO_ENTREGUE,
            'aci' => ['valor_repassado' => '100'],
            'perfil' => ['ativos' => 10],
        ]);

        FormularioFederacao::query()->create([
            'federacao_id' => $fedAtiva->id,
            'ano_referencia' => 2026,
            'status' => EstatisticaService::FORMULARIO_ENTREGUE,
            'perfil' => ['ativos' => 8],
            'aci' => ['valor' => '50'],
        ]);

        FormularioLocal::query()->create([
            'local_id' => $localComRelatorio->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 5, 'cooperadores' => 1],
        ]);

        Ranking::query()->create([
            'sinodal_id' => $sinodalA->id,
            'ano_referencia' => 2025,
            'pontuacao' => 70,
            'posicao' => 2,
            'form_fed_entregue' => 1,
            'form_local_entregue' => 1,
        ]);

        // Sinodal B sem dados, só para garantir cobertura de inativa
        $this->createFederacao($sinodalB, $base['estado'], ['sigla' => 'FBB']);

        $dados = EstatisticaService::getDadosQualidadeEstatistica()->keyBy('id');

        $this->assertTrue($dados->has($sinodalA->id));
        $this->assertTrue($dados->has($sinodalB->id));

        $rowA = $dados[$sinodalA->id];
        $this->assertSame(1, $rowA['entregue']);
        $this->assertSame(
            EstatisticaService::getPorcentagemFormularioFederacao($sinodalA->id, 2026),
            $rowA['federacoes']
        );
        $this->assertSame(
            EstatisticaService::getPorcentagemFormularioLocal($sinodalA->id, 2026),
            $rowA['locais']
        );
        $this->assertSame(
            EstatisticaService::getDadosFormularioFederacao($sinodalA->id, 2026)
                ->where('formulario', '!=', 0)
                ->count(),
            $rowA['qtd_fomr_fed']
        );
        $this->assertSame(
            EstatisticaService::getDadosFormularioLocal($sinodalA->id, 2026)
                ->where('formulario', '!=', 0)
                ->count(),
            $rowA['qtd_fomr_local']
        );
        $this->assertSame(
            EstatisticaService::calcularQualidade($sinodalA->id, 2026),
            $rowA['qualidade']
        );
        $this->assertSame('70 (2)', $rowA['ultima_pontuacao']);
        $this->assertStringContainsString('(Inativa)', $dados[$sinodalB->id]['nome']);

        // localFedSem existe mas fed sem relatório: não entra no numerador da qualidade
        $this->assertGreaterThan(0, $rowA['qualidade']);
        $this->assertNotNull($localSemRelatorio->id);
        $this->assertNotNull($localFedSem->id);
    }

    public function test_atualizar_ranking_preserva_empate_por_qualidade(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano', 'valor' => '2026']
        );

        $base = $this->seedBaseHierarchia();
        $sinodalA = $this->createSinodal($base['regiao'], ['sigla' => 'RAA']);
        $sinodalB = $this->createSinodal($base['regiao'], ['sigla' => 'RBB']);

        EstatisticaService::atualizarRanking();

        $rankings = Ranking::query()
            ->where('ano_referencia', 2026)
            ->whereIn('sinodal_id', [$sinodalA->id, $sinodalB->id])
            ->get();

        $this->assertCount(2, $rankings);
        $this->assertSame(
            $rankings->first()->posicao,
            $rankings->last()->posicao
        );
    }
}
