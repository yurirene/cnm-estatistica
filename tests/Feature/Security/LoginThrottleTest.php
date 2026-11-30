<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Tests\Support\CreatesUsersAndRoles;
use Tests\TestCase;

class LoginThrottleTest extends TestCase
{
    use RefreshDatabase;
    use CreatesUsersAndRoles;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login');
    }

    public function test_web_login_is_throttled_after_excess_attempts(): void
    {
        $user = $this->createUserWithRole(User::ROLE_LOCAL, [
            'password' => Hash::make('senha-correta'),
            'email' => 'throttle@example.test',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => $user->email,
                'password' => 'errada',
            ]);
        }

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'errada',
        ])->assertStatus(429);
    }
}
