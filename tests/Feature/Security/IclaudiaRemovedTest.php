<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class IclaudiaRemovedTest extends TestCase
{
    public function test_iclaudia_endpoint_returns_not_found(): void
    {
        $this->get('/api/iClaudia')->assertNotFound();
        $this->postJson('/api/iClaudia', ['message' => ['text' => 'oi']])->assertNotFound();
    }
}
