<?php

namespace Tests\Feature\Performance;

use App\Models\FormularioFederacao;
use App\Models\FormularioLocal;
use App\Models\FormularioSinodal;
use App\Models\Parametro;
use App\Models\User;
use App\Models\ValorAciAno;
use App\Services\DatatableAjaxService;
use App\Services\Estatistica\EstatisticaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class FormulariosEntreguesTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    protected function setUp(): void
    {
        parent::setUp();
        EstatisticaService::limparCacheParametros();
    }

    public function test_formularios_entregues_sinodal_retorna_contagens_corretas(): void
    {
        Parametro::query()->updateOrCreate(
            ['nome' => 'ano_referencia'],
            ['descricao' => 'Ano', 'valor' => '2026']
        );
        Parametro::query()->updateOrCreate(
            ['nome' => 'min_aci'],
            ['descricao' => 'Min ACI', 'valor' => '80']
        );
        ValorAciAno::query()->updateOrCreate(
            ['ano' => 2026],
            ['valor' => 24.0]
        );

        $base = $this->seedBaseHierarchia();
        $sinodal = $this->createSinodal($base['regiao']);
        $federacao = $this->createFederacao($sinodal, $base['estado']);
        $localCom = $this->createLocal($federacao);
        $this->createLocal($federacao);

        FormularioSinodal::query()->create([
            'sinodal_id' => $sinodal->id,
            'ano_referencia' => 2026,
            'status' => EstatisticaService::FORMULARIO_ENTREGUE,
            'aci' => ['valor_repassado' => '10'],
            'perfil' => ['ativos' => 1],
        ]);

        FormularioFederacao::query()->create([
            'federacao_id' => $federacao->id,
            'ano_referencia' => 2026,
            'status' => EstatisticaService::FORMULARIO_ENTREGUE,
            'perfil' => ['ativos' => 20],
            'aci' => ['valor' => '100'],
        ]);

        FormularioLocal::query()->create([
            'local_id' => $localCom->id,
            'ano_referencia' => 2026,
            'perfil' => ['ativos' => 5, 'cooperadores' => 0],
        ]);

        $user = $this->createUserWithRole(User::ROLE_DIRETORIA, [
            'regiao_id' => $base['regiao']->id,
        ]);

        $this->actingAs($user);

        $response = DatatableAjaxService::formulariosEntregues('Sinodal');
        $payload = $response->getData(true);
        $rows = collect($payload['data'] ?? []);

        $row = $rows->firstWhere('id', $sinodal->id);
        $this->assertNotNull($row);
        $this->assertSame(1, $row['entregue']);
        $this->assertSame('1/1', $row['federacoes']);
        $this->assertSame('1/2', $row['locais']);
        $this->assertSame('parcial', $row['status']);
        $this->assertFalse($row['zero_resposta']);
        $this->assertStringStartsWith('R$', $row['aci_necessaria']);
    }
}
