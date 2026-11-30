<?php

namespace Tests\Feature\Security;

use App\Http\Requests\StoreFormularioLocalRequest;
use App\Models\FormularioComplementarFederacao;
use App\Models\FormularioComplementarSinodal;
use App\Models\User;
use App\Services\Formularios\FormularioComplementarService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class IdorFormulariosTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_other_sinodal_cannot_update_complementar_sinodal(): void
    {
        $a = $this->createSinodalUser(['dashboard.formulario-complementar-sinodal.update']);
        $b = $this->createSinodal();
        $formulario = $this->criarComplementarSinodal($b->id);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.formulario-complementar-sinodal.update', $formulario->id), $this->payload())
            ->assertForbidden();

        $this->assertNull($formulario->fresh()->formulario);
    }

    public function test_owner_sinodal_can_update_complementar_sinodal(): void
    {
        $a = $this->createSinodalUser(['dashboard.formulario-complementar-sinodal.update']);
        $formulario = $this->criarComplementarSinodal($a['sinodal']->id);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.formulario-complementar-sinodal.update', $formulario->id), $this->payload())
            ->assertRedirect(route('dashboard.formulario-complementar-sinodal.index'));

        $this->assertNotNull($formulario->fresh()->formulario);
    }

    public function test_other_federacao_cannot_update_complementar_federacao(): void
    {
        $sinodal = $this->createSinodal();
        $fedA = $this->createFederacao($sinodal);
        $fedB = $this->createFederacao($sinodal);
        $user = $this->createUserWithRole(User::ROLE_FEDERACAO, [
            'sinodal_id' => $sinodal->id,
            'federacao_id' => $fedA->id,
            'regiao_id' => $sinodal->regiao_id,
        ], ['dashboard.formulario-complementar-federacao.update']);

        $formulario = FormularioComplementarFederacao::query()->create([
            'federacao_id' => $fedB->id,
            'ano' => (int) date('Y'),
        ]);

        $this->actingAs($user)
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.formulario-complementar-federacao.update', $formulario->id), $this->payload())
            ->assertForbidden();

        $this->assertNull($formulario->fresh()->formulario);
    }

    public function test_service_rethrows_403_instead_of_generic_exception(): void
    {
        $a = $this->createSinodalUser();
        $b = $this->createSinodal();
        $formulario = $this->criarComplementarSinodal($b->id);

        $this->actingAs($a['user']);

        try {
            FormularioComplementarService::update(
                $formulario->id,
                $this->payload(),
                FormularioComplementarService::TIPO_FORMULARIO_SINODAL
            );
            $this->fail('Esperava 403.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
    }

    public function test_store_formulario_local_rejects_foreign_local_id(): void
    {
        $a = $this->createLocalUser();
        $outro = $this->createLocalUser();

        $this->actingAs($a['user']);

        $regras = (new StoreFormularioLocalRequest())->setUserResolver(fn () => $a['user'])->rules();

        $this->assertTrue(
            Validator::make(['local_id' => $a['local']->id], ['local_id' => $regras['local_id']])->passes()
        );
        $this->assertTrue(
            Validator::make(['local_id' => $outro['local']->id], ['local_id' => $regras['local_id']])->fails()
        );
        $this->assertTrue(
            Validator::make([], ['local_id' => $regras['local_id']])->fails()
        );
    }

    private function criarComplementarSinodal(string $sinodalId): FormularioComplementarSinodal
    {
        return FormularioComplementarSinodal::query()->create([
            'sinodal_id' => $sinodalId,
            'ano' => (int) date('Y'),
        ]);
    }

    private function payload(): array
    {
        $campos = [[
            'type' => 'text',
            'name' => 'campo-1',
            'label' => 'Pergunta 1',
        ]];

        return [
            'formulario' => json_encode(json_encode($campos)),
            'status' => '1',
        ];
    }
}
