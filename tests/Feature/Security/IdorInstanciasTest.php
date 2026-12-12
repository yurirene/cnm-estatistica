<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class IdorInstanciasTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    public function test_sinodal_cannot_update_federacao_of_another_sinodal(): void
    {
        $a = $this->createSinodalUser(['dashboard.federacoes.update']);
        $outra = $this->createSinodal();
        $federacaoAlvo = $this->createFederacao($outra);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.federacoes.update', $federacaoAlvo->id), [
                'nome' => 'Hack',
                'sigla' => 'HCK',
                'estado_id' => $federacaoAlvo->estado_id,
                'sinodal_id' => $a['sinodal']->id,
                'status' => 'A',
                'email_usuario' => 'intruso+' . uniqid() . '@example.test',
                'nome_usuario' => 'Intruso',
            ])
            ->assertForbidden();

        $this->assertSame($outra->id, $federacaoAlvo->fresh()->sinodal_id);
        $this->assertNotSame('Hack', $federacaoAlvo->fresh()->nome);
    }

    public function test_federacao_cannot_update_local_of_another_federacao(): void
    {
        $a = $this->createFederacaoUser(['dashboard.locais.update']);
        $outraSinodal = $this->createSinodal();
        $outraFederacao = $this->createFederacao($outraSinodal);
        $localAlvo = $this->createLocal($outraFederacao);

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.locais.update', $localAlvo->id), [
                'nome' => 'Hack Local',
                'federacao_id' => $a['federacao']->id,
                'status' => 'A',
                'email_usuario' => 'intruso-local+' . uniqid() . '@example.test',
                'nome_usuario' => 'Intruso',
            ])
            ->assertForbidden();

        $this->assertSame($outraFederacao->id, $localAlvo->fresh()->federacao_id);
        $this->assertNotSame('Hack Local', $localAlvo->fresh()->nome);
    }

    public function test_local_cannot_update_info_of_another_local(): void
    {
        $owner = $this->createLocalUser(['dashboard.locais.update-info']);
        $intruso = $this->createLocalUser(['dashboard.locais.update-info']);

        $this->actingAs($intruso['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.locais.update-info', $owner['local']->id), [
                'nome' => 'Nome Roubado',
                'midias_sociais' => [],
            ])
            ->assertForbidden();

        $this->assertNotSame('Nome Roubado', $owner['local']->fresh()->nome);
    }

    public function test_sinodal_cannot_update_info_of_another_sinodal(): void
    {
        $a = $this->createSinodalUser(['dashboard.sinodais.update-info']);
        $b = $this->createSinodal();

        $this->actingAs($a['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.sinodais.update-info', $b->id), [
                'nome' => 'Sinodal Roubada',
                'sinodo' => 'X',
                'midias_sociais' => [],
            ])
            ->assertForbidden();

        $this->assertNotSame('Sinodal Roubada', $b->fresh()->nome);
    }

    public function test_owner_federacao_can_update_own_info(): void
    {
        $bundle = $this->createFederacaoUser(['dashboard.federacoes.update-info']);

        $this->actingAs($bundle['user'])
            ->withoutMiddleware([\App\Http\Middleware\AuthSistema::class])
            ->put(route('dashboard.federacoes.update-info', $bundle['federacao']->id), [
                'nome' => 'Federação Própria',
                'presbiterio' => 'Presbitério',
                'midias_sociais' => [],
            ])
            ->assertRedirect(route('dashboard.home'));

        $this->assertSame('Federação Própria', $bundle['federacao']->fresh()->nome);
    }

    public function test_bootstrap_helper_escapes_html(): void
    {
        $html = \App\Helpers\BootstrapHelper::badge('primary', '<script>alert(1)</script>', true);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);

        $link = \App\Helpers\BootstrapHelper::buttonLink(
            'primary',
            'Ver',
            'https://example.test/" onclick="alert(1)',
            true
        );
        $this->assertStringContainsString('href="https://example.test/&quot; onclick=&quot;alert(1)"', $link);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*"\s+onclick=/', $link);
    }
}
