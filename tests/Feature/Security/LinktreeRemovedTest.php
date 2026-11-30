<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class LinktreeRemovedTest extends TestCase
{
    public function test_linktree_endpoints_return_not_found(): void
    {
        $this->postJson('/api/linktree/validar-login', [
            'email' => 'a@b.com',
            'password' => 'x',
        ])->assertNotFound();

        $this->getJson('/api/linktree/links')->assertNotFound();
        $this->postJson('/api/linktree/links', [
            'name' => 'x',
            'url' => 'https://example.com',
        ])->assertNotFound();
        $this->deleteJson('/api/linktree/remover-link/1')->assertNotFound();
    }
}
