<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class DropProdutosAvisosMigrationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_usuarios_de_roles_produtos_vao_para_secretariado_comum(): void
    {
        $fallback = $this->createRole(User::ROLE_SECRETARIADO_COMUM);
        $produtos = $this->createRole('secreatria_produtos');

        $usuario = $this->createUserWithRole(User::ROLE_LOCAL, [
            'email' => 'ex-produtos@example.test',
        ]);
        $usuario->role_id = $produtos->id;
        $usuario->save();

        $migration = require database_path('migrations/2026_11_30_000100_drop_produtos_e_avisos.php');
        $migration->up();

        $this->assertSame((int) $fallback->id, (int) $usuario->fresh()->role_id);
        $this->assertDatabaseMissing('roles', ['name' => 'secreatria_produtos']);
        $this->assertTrue(
            DB::table('roles')->where('name', User::ROLE_SECRETARIADO_COMUM)->exists()
        );
    }
}
