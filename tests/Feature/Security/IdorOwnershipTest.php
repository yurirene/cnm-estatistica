<?php

namespace Tests\Feature\Security;

use App\Models\Apps\Site\Evento;
use App\Models\Apps\Tesouraria\Categoria;
use App\Models\ColetorDados;
use App\Models\Diretorias\DiretoriaLocal;
use App\Models\User;
use App\Services\Apps\EventoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class IdorOwnershipTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_sinodal_cannot_update_status_of_another_sinodal_evento(): void
    {
        $a = $this->createSinodalUser();
        $b = $this->createSinodal();
        $evento = EventoService::criarEvento($b);

        $this->actingAs($a['user']);

        foreach ([
            fn () => EventoService::updateStatus($evento->id),
            fn () => EventoService::limparConfig($evento->id),
            fn () => EventoService::statusInscrito($evento->id, 1),
        ] as $acao) {
            try {
                $acao();
                $this->fail('Esperava 403 para IDOR de evento.');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
        }

        $this->assertEquals(0, (int) $evento->fresh()->status);
    }

    public function test_sinodal_cannot_toggle_evento_status_via_http(): void
    {
        $a = $this->createSinodalUser();
        $b = $this->createSinodal();
        $evento = EventoService::criarEvento($b);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.apps.sites.status-evento', $evento->id))
            ->assertForbidden();

        $this->assertEquals(0, (int) $evento->fresh()->status);
    }

    public function test_owner_sinodal_can_toggle_own_evento_status(): void
    {
        $a = $this->createSinodalUser();
        $evento = EventoService::criarEvento($a['sinodal']);

        $this->actingAs($a['user']);
        EventoService::updateStatus($evento->id);

        $this->assertEquals(1, (int) $evento->fresh()->status);
    }

    public function test_other_local_cannot_delete_coletor_dados(): void
    {
        $owner = $this->createLocalUser(['dashboard.coletor-dados.delete']);
        $intruso = $this->createLocalUser(['dashboard.coletor-dados.delete']);

        $coleta = ColetorDados::query()->create([
            'local_id' => $owner['local']->id,
            'ano' => (int) date('Y'),
            'status' => false,
            'resposta' => [],
        ]);

        $this->actingAs($intruso['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->delete(route('dashboard.coletor-dados.delete', $coleta->id))
            ->assertForbidden();

        $this->assertDatabaseHas('coletor_dados', ['id' => $coleta->id]);
    }

    public function test_owner_local_can_delete_coletor_dados(): void
    {
        $owner = $this->createLocalUser(['dashboard.coletor-dados.delete']);

        $coleta = ColetorDados::query()->create([
            'local_id' => $owner['local']->id,
            'ano' => (int) date('Y'),
            'status' => false,
            'resposta' => [],
        ]);

        $this->actingAs($owner['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->delete(route('dashboard.coletor-dados.delete', $coleta->id))
            ->assertRedirect();

        $this->assertDatabaseMissing('coletor_dados', ['id' => $coleta->id]);
    }

    public function test_other_local_cannot_update_diretoria_local(): void
    {
        $owner = $this->createLocalUser(['dashboard.diretoria-local.update']);
        $intruso = $this->createLocalUser(['dashboard.diretoria-local.update']);

        $diretoria = DiretoriaLocal::query()->create([
            'local_id' => $owner['local']->id,
            'path_presidente' => 'Original',
        ]);

        $this->actingAs($intruso['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.diretoria-local.update', $diretoria->id), ['path_presidente' => 'Hack'])
            ->assertForbidden();

        $this->assertSame('Original', $diretoria->fresh()->path_presidente);
    }

    public function test_owner_local_can_update_diretoria_local_but_not_reassign_local(): void
    {
        $owner = $this->createLocalUser(['dashboard.diretoria-local.update']);
        $outro = $this->createLocalUser();

        $diretoria = DiretoriaLocal::query()->create([
            'local_id' => $owner['local']->id,
            'path_presidente' => 'Original',
        ]);

        $this->actingAs($owner['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.diretoria-local.update', $diretoria->id), [
                'path_presidente' => 'Novo',
                'local_id' => $outro['local']->id,
            ])
            ->assertRedirect(route('dashboard.diretoria-local.index'));

        $fresh = $diretoria->fresh();
        $this->assertSame('Novo', $fresh->path_presidente);
        $this->assertSame($owner['local']->id, $fresh->local_id);
    }

    public function test_categoria_is_scoped_to_user_instance(): void
    {
        $a = $this->createSinodalUser();
        $b = $this->createSinodal();

        $propria = Categoria::query()->create(['nome' => 'A', 'sinodal_id' => $a['sinodal']->id]);
        $alheia = Categoria::query()->create(['nome' => 'B', 'sinodal_id' => $b->id]);

        $this->actingAs($a['user']);

        $this->assertNotNull(Categoria::query()->find($propria->id));
        $this->assertNull(Categoria::query()->find($alheia->id));
        $this->assertSame(1, Categoria::query()->count());
    }
}
