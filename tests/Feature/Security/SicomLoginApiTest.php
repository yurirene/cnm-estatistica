<?php

namespace Tests\Feature\Security;

use App\Models\User;
use App\Services\Api\SicomJwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class SicomLoginApiTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    private string $token = 'sicom-secret';
    private string $jwtSecret = 'testing-sicom-jwt-secret';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'services.sicom.api_token' => $this->token,
            'services.sicom.jwt_secret' => $this->jwtSecret,
            'services.sicom.jwt_ttl' => 120,
        ]);
        RateLimiter::clear('login');
    }

    public function test_sinodal_recebe_jwt_de_handoff(): void
    {
        $bundle = $this->createSinodalUser();
        $bundle['user']->forceFill([
            'password' => Hash::make('senha-secreta'),
        ])->save();

        $response = $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => 'senha-secreta',
            ])
            ->assertOk()
            ->assertJsonStructure(['token']);

        $claims = SicomJwtService::decodeWithSecret($response->json('token'), $this->jwtSecret);

        $this->assertSame($bundle['user']->email, $claims['email']);
        $this->assertSame($bundle['user']->name, $claims['name']);
        $this->assertSame($bundle['sinodal']->id, $claims['tenant_id']);
        $this->assertTrue($claims['sinodal']);
        $this->assertSame(SicomJwtService::ISSUER, $claims['iss']);
        $this->assertSame(SicomJwtService::AUDIENCE, $claims['aud']);
        $this->assertNotEmpty($claims['jti']);
    }

    public function test_federacao_recebe_jwt_de_handoff(): void
    {
        $bundle = $this->createFederacaoUser();
        $bundle['user']->forceFill([
            'password' => Hash::make('senha-secreta'),
        ])->save();

        $response = $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => 'senha-secreta',
            ])
            ->assertOk();

        $claims = SicomJwtService::decodeWithSecret($response->json('token'), $this->jwtSecret);

        $this->assertSame($bundle['federacao']->id, $claims['tenant_id']);
        $this->assertFalse($claims['sinodal']);
    }

    public function test_perfil_local_e_recusado(): void
    {
        $bundle = $this->createLocalUser();
        $bundle['user']->forceFill([
            'password' => Hash::make('senha-secreta'),
        ])->save();

        $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => 'senha-secreta',
            ])
            ->assertForbidden()
            ->assertJsonPath('message', 'Perfil não autorizado para o SICOM');
    }

    public function test_must_change_password_e_recusado(): void
    {
        $bundle = $this->createSinodalUser();
        $bundle['user']->forceFill([
            'password' => Hash::make('123'),
            'must_change_password' => true,
        ])->save();

        $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => '123',
            ])
            ->assertForbidden()
            ->assertJsonPath(
                'message',
                'É necessário trocar a senha na Plataforma UMP antes de acessar o SICOM'
            );
    }

    public function test_credenciais_invalidas_retornam_401(): void
    {
        $bundle = $this->createSinodalUser();

        $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => 'errada',
            ])
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Credenciais inválidas');
    }

    public function test_usuario_inativo_nao_autentica(): void
    {
        $bundle = $this->createSinodalUser();
        $bundle['user']->forceFill([
            'password' => Hash::make('senha-secreta'),
            'status' => false,
        ])->save();

        $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => $bundle['user']->email,
                'password' => 'senha-secreta',
            ])
            ->assertUnauthorized();
    }

    public function test_login_exige_token_sicom(): void
    {
        $this->postJson('/api/sicom/login', [
            'email' => 'a@b.com',
            'password' => 'x',
        ])->assertUnauthorized();
    }

    public function test_login_e_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->withToken($this->token)
                ->postJson('/api/sicom/login', [
                    'email' => 'throttle@example.test',
                    'password' => 'errada',
                ]);
        }

        $this->withToken($this->token)
            ->postJson('/api/sicom/login', [
                'email' => 'throttle@example.test',
                'password' => 'errada',
            ])
            ->assertStatus(429);
    }
}
