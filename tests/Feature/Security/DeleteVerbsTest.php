<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class DeleteVerbsTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_get_delete_routes_are_gone_for_instancias(): void
    {
        $bundle = $this->createLocalUser([
            'dashboard.sinodais.delete',
            'dashboard.federacoes.delete',
            'dashboard.locais.delete',
        ]);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->get('/dashboard/sinodais/' . $bundle['sinodal']->id . '/delete')
            ->assertStatus(405);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->get('/dashboard/federacoes/' . $bundle['federacao']->id . '/delete')
            ->assertStatus(405);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->get('/dashboard/umps-locais/' . $bundle['local']->id . '/delete')
            ->assertStatus(405);
    }

    public function test_guest_cannot_delete_via_delete_method(): void
    {
        $bundle = $this->createLocalUser();

        $this->delete('/dashboard/umps-locais/' . $bundle['local']->id . '/delete')
            ->assertRedirect();
    }

    public function test_get_destructive_leftovers_are_gone(): void
    {
        $user = $this->createUserWithRole('admin-test');

        $paths = [
            '/dashboard/pesquisas/1/limpar-respostas',
            '/dashboard/adote-missionario/remover-vinculos',
            '/dashboard/apps/sites/sin-1/remover-galeria/1',
            '/dashboard/apps/sites/sin-1/remover-secretaria/x/y',
            '/dashboard/apps/sites/evt-1/limpar-config',
            '/dashboard/apps/sites/evt-1/remover-inscrito/1',
            '/dashboard/apps/sites/evt-1/limpar-lista',
            '/dashboard/ce/remover-documentos/1',
            '/dashboard/comissao-executiva/1/encerrar',
            '/dashboard/tarefas/1/encerrar',
            '/dashboard/auxilio-pmf/1/encerrar',
            '/dashboard/adote-missionario/sincronizar-jmn',
            '/dashboard/adote-missionario/1/adotar',
            '/dashboard/auxilio-pmf/proposta/1/aprovar',
            '/dashboard/estatistica/atualizar-tudo',
            '/dashboard/apps/sites/evt-1/status-evento',
        ];

        foreach ($paths as $path) {
            $this->actingAs($user)
                ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
                ->get($path)
                ->assertStatus(405);
        }
    }
}
