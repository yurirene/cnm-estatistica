<?php

namespace Tests\Feature\Security;

use Tests\TestCase;

class SanctumRemovedTest extends TestCase
{
    public function test_api_user_route_no_longer_exists(): void
    {
        $this->getJson('/api/user')->assertNotFound();
    }
}
