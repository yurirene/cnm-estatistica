<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\UserService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class UserRoleHierarchyTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_nao_admin_nao_pode_atribuir_role_fora_da_hierarquia(): void
    {
        $this->seedHierarchyRoles();

        $ator = $this->makeActorWithRoleId(2);

        $this->actingAs($ator);

        $this->expectException(ValidationException::class);

        UserService::store(new Request([
            'name' => 'Invasor',
            'email' => 'invasor@example.test',
            'role_id' => 1,
        ]));
    }

    public function test_ator_pode_criar_role_permitida_pela_hierarquia(): void
    {
        $this->seedHierarchyRoles();

        $ator = $this->makeActorWithRoleId(2);

        $this->actingAs($ator);

        $usuario = UserService::store(new Request([
            'name' => 'Federação Nova',
            'email' => 'fed-nova@example.test',
            'role_id' => 8,
        ]));

        $this->assertSame(8, (int) $usuario->role_id);
    }

    public function test_store_http_rejeita_role_fora_da_hierarquia(): void
    {
        $this->seedHierarchyRoles();

        $ator = $this->makeActorWithRoleId(2);

        $response = $this->actingAs($ator)
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->post(route('dashboard.usuarios.store'), [
                'name' => 'Hack',
                'email' => 'hack@example.test',
                'role_id' => 1,
            ]);

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('users', ['email' => 'hack@example.test']);
    }

    private function makeActorWithRoleId(int $roleId): User
    {
        $user = new User([
            'name' => 'Ator Hierarquia',
            'email' => 'ator-' . $roleId . '-' . uniqid() . '@example.test',
            'password' => bcrypt('password'),
            'status' => true,
            'admin' => false,
            'must_change_password' => false,
        ]);
        $user->role_id = $roleId;
        $user->save();

        return $user->fresh();
    }

    private function seedHierarchyRoles(): void
    {
        DB::table('permission_role')->delete();
        DB::table('roles')->delete();

        // IDs alinhados a UserService::HIERARQUIA (produção).
        $names = [
            1 => User::ROLE_ADMINISTRADOR,
            2 => User::ROLE_DIRETORIA,
            3 => User::ROLE_SEC_EXECUTIVA,
            8 => User::ROLE_FEDERACAO,
            9 => User::ROLE_LOCAL,
            10 => User::ROLE_PRESIDENTE,
        ];

        foreach ($names as $id => $name) {
            DB::table('roles')->insert([
                'id' => $id,
                'name' => $name,
                'slug' => $name,
                'description' => $name,
                'system' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
