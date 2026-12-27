<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class NavbarUsuarioMobileTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_menu_do_usuario_da_barra_superior_fica_oculto_no_mobile(): void
    {
        $bundle = $this->createLocalUser();

        $response = $this->actingAs($bundle['user'])->get(route('dashboard.home'));

        $response->assertOk();
        $response->assertSee('navbar-nav align-items-center ml-auto d-none d-md-flex', false);
        $response->assertSee('nav align-items-center d-md-none', false);
        $response->assertSee('fa-user-circle', false);
        $response->assertSee('Trocar Senha', false);
        $response->assertSee('Logout', false);
    }

    public function test_menu_mobile_da_sidebar_inclui_copiar_token_quando_ha_instancia(): void
    {
        $bundle = $this->createLocalUser();

        $response = $this->actingAs($bundle['user'])->get(route('dashboard.home'));

        $response->assertOk();
        $html = $response->getContent();

        $this->assertNotFalse(
            preg_match(
                '/<ul class="nav align-items-center d-md-none">.*?<\/ul>/s',
                $html,
                $matches
            )
        );

        $this->assertStringContainsString('Copiar Meu Token', $matches[0]);
        $this->assertStringContainsString((string) $bundle['local']->id, $matches[0]);
        $this->assertSame(User::ROLE_LOCAL, $bundle['user']->role->name);
    }
}
