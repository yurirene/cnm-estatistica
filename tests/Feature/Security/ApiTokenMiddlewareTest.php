<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class ApiTokenMiddlewareTest extends TestCase
{
    public function test_sicom_rejects_missing_token(): void
    {
        config(['services.sicom.api_token' => 'sicom-secret']);

        $this->getJson('/api/validar-token/abc')
            ->assertUnauthorized();
    }

    public function test_sicom_rejects_invalid_token(): void
    {
        config(['services.sicom.api_token' => 'sicom-secret']);

        $this->withHeader('Authorization', 'Bearer wrong')
            ->getJson('/api/validar-token/abc')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid token');
    }

    public function test_sicom_rejects_when_expected_token_empty(): void
    {
        config(['services.sicom.api_token' => '']);

        $this->withHeader('Authorization', 'Bearer anything')
            ->getJson('/api/validar-token/abc')
            ->assertUnauthorized();
    }

    public function test_executiva_rejects_invalid_token(): void
    {
        config(['services.executiva.api_token' => 'exec-secret']);

        $this->withHeader('Authorization', 'Bearer wrong')
            ->getJson('/api/executiva/sinodais')
            ->assertStatus(401)
            ->assertJsonPath('message', 'Invalid token');
    }
}
