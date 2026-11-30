<?php

namespace Tests\Feature\Security;

use App\Models\CongressoNacional\DelegadoCongressoNacional;
use App\Models\User;
use App\Services\Apps\SiteService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class IdorSitesCongressoTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_sinodal_cannot_update_another_sinodal_site_config(): void
    {
        $a = $this->createSinodalUser();
        $b = $this->createSinodal();

        $this->actingAs($a['user']);

        try {
            SiteService::atualizarConfig($b->id, [
                'chave' => 0,
                'config' => 'titulo',
                'valor' => 'hack',
            ]);
            $this->fail('Esperava 403 para IDOR de site.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_sinodal_cannot_delete_another_sinodal_delegado(): void
    {
        $a = $this->createSinodalUser(['dashboard.cn.sinodal.delegado.delete']);
        $b = $this->createSinodal();

        $delegado = DelegadoCongressoNacional::query()->create([
            'nome' => 'Delegado B',
            'sinodal_id' => $b->id,
            'status' => DelegadoCongressoNacional::STATUS_PENDENTE,
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ]);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->delete(route('dashboard.cn.sinodal.delegado.delete', $delegado->id))
            ->assertForbidden();

        $this->assertDatabaseHas('congresso_nacional_delegados', [
            'id' => $delegado->id,
        ]);
    }

    public function test_owner_sinodal_can_delete_own_delegado(): void
    {
        $a = $this->createSinodalUser(['dashboard.cn.sinodal.delegado.delete']);

        $delegado = DelegadoCongressoNacional::query()->create([
            'nome' => 'Delegado A',
            'sinodal_id' => $a['sinodal']->id,
            'status' => DelegadoCongressoNacional::STATUS_PENDENTE,
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ]);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->delete(route('dashboard.cn.sinodal.delegado.delete', $delegado->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('congresso_nacional_delegados', [
            'id' => $delegado->id,
        ]);
    }

    public function test_sinodal_cannot_update_another_sinodal_delegado(): void
    {
        $a = $this->createSinodalUser(['dashboard.cn.sinodal.delegado.update']);
        $b = $this->createSinodal();

        $delegado = DelegadoCongressoNacional::query()->create([
            'nome' => 'Delegado B',
            'sinodal_id' => $b->id,
            'status' => DelegadoCongressoNacional::STATUS_PENDENTE,
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ]);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.cn.sinodal.delegado.update', $delegado->id), $this->payloadDelegado('Hack'))
            ->assertForbidden();

        $this->assertDatabaseHas('congresso_nacional_delegados', [
            'id' => $delegado->id,
            'nome' => 'Delegado B',
        ]);
    }

    public function test_owner_sinodal_can_update_own_delegado(): void
    {
        $a = $this->createSinodalUser(['dashboard.cn.sinodal.delegado.update']);

        $delegado = DelegadoCongressoNacional::query()->create([
            'nome' => 'Delegado A',
            'sinodal_id' => $a['sinodal']->id,
            'status' => DelegadoCongressoNacional::STATUS_PENDENTE,
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ]);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.cn.sinodal.delegado.update', $delegado->id), $this->payloadDelegado('Delegado A Atualizado'))
            ->assertRedirect(route('dashboard.cn.sinodal.index'));

        $this->assertDatabaseHas('congresso_nacional_delegados', [
            'id' => $delegado->id,
            'nome' => 'Delegado A Atualizado',
            'cpf' => '52998224725',
        ]);
    }

    public function test_federacao_cannot_update_delegado_of_another_federacao(): void
    {
        $sinodal = $this->createSinodal();
        $fedA = $this->createFederacao($sinodal);
        $fedB = $this->createFederacao($sinodal);
        $user = $this->createUserWithRole(User::ROLE_FEDERACAO, [
            'sinodal_id' => $sinodal->id,
            'federacao_id' => $fedA->id,
            'regiao_id' => $sinodal->regiao_id,
        ], ['dashboard.cn.federacao.delegado.update']);

        $delegado = DelegadoCongressoNacional::query()->create([
            'nome' => 'Delegado Fed B',
            'sinodal_id' => $sinodal->id,
            'federacao_id' => $fedB->id,
            'status' => DelegadoCongressoNacional::STATUS_PENDENTE,
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ]);

        $this->actingAs($user)
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.cn.federacao.delegado.update', $delegado->id), $this->payloadDelegado('Hack'))
            ->assertForbidden();

        $this->assertDatabaseHas('congresso_nacional_delegados', [
            'id' => $delegado->id,
            'nome' => 'Delegado Fed B',
        ]);
    }

    private function payloadDelegado(string $nome): array
    {
        return [
            'nome' => $nome,
            'telefone' => '(11) 99999-9999',
            'cpf' => '529.982.247-25',
            'oficial' => DelegadoCongressoNacional::OFICIAL_NAO,
        ];
    }
}
