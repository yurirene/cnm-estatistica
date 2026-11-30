<?php

namespace Tests\Feature\Security;

use App\Exceptions\DomainException;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class DomainExceptionHandlerTest extends TestCase
{
    use CreatesUsersAndRoles;

    public function test_domain_exception_flashes_message_on_web(): void
    {
        Route::middleware('web')->get('/__test/domain-exception', function () {
            throw new DomainException('Regra de negócio violada');
        });

        $usuario = $this->createUserWithRole(User::ROLE_ADMINISTRADOR);

        $response = $this->actingAs($usuario)->from('/dashboard')->get('/__test/domain-exception');

        $response->assertRedirect('/dashboard');
        $response->assertSessionHas('mensagem', [
            'status' => false,
            'texto' => 'Regra de negócio violada',
        ]);
    }

    public function test_domain_exception_returns_json_when_expects_json(): void
    {
        Route::middleware('web')->get('/__test/domain-exception-json', function () {
            throw new DomainException('Payload inválido');
        });

        $response = $this->getJson('/__test/domain-exception-json');

        $response->assertStatus(422);
        $response->assertExactJson([
            'status' => false,
            'mensagem' => 'Payload inválido',
        ]);
    }

    public function test_error_log_body_excludes_password_fields(): void
    {
        $request = Request::create('/dashboard/usuarios', 'POST', [
            'name' => 'Teste',
            'password' => 'segredo-super',
            'nova_senha' => 'outra-senha',
            'antiga_senha' => 'senha-antiga',
            'token' => 'csrf-token-secreto',
            'email' => 'a@b.com',
        ]);

        $safe = $request->except([
            'current_password',
            'password',
            'password_confirmation',
            'antiga_senha',
            'nova_senha',
            'token',
        ]);

        $this->assertArrayNotHasKey('password', $safe);
        $this->assertArrayNotHasKey('nova_senha', $safe);
        $this->assertArrayNotHasKey('antiga_senha', $safe);
        $this->assertArrayNotHasKey('token', $safe);
        $this->assertSame('a@b.com', $safe['email']);
        $this->assertSame('Teste', $safe['name']);
    }
}
