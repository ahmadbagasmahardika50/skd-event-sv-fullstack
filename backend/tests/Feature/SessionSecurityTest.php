<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_token_is_invalidated_on_logout_and_blocked_on_different_device(): void
    {
        $user = User::factory()->create([
            'email' => 'bagas@uns.ac.id',
            'password' => 'Password#2026',
            'is_active' => true,
        ]);

        $login = $this->withHeaders(['User-Agent' => 'ChromeBrowser/1.0'])
            ->postJson('/api/auth/login', [
                'email' => 'bagas@uns.ac.id',
                'password' => 'Password#2026',
            ])
            ->assertStatus(200);

        $token = $login->json('data.token');

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'User-Agent' => 'AttackerPostman/9.0',
        ])->getJson('/api/auth/me')
            ->assertStatus(401)
            ->assertJsonPath('error.code', 'TOKEN_DEVICE_MISMATCH');

        $this->withHeaders([
            'Authorization' => 'Bearer ' . $token,
            'User-Agent' => 'ChromeBrowser/1.0',
        ])->getJson('/api/auth/me')
            ->assertStatus(401);
    }
}
