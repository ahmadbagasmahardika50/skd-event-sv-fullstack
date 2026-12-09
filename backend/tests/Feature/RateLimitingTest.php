<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    public function test_login_endpoint_blocks_after_five_attempts_per_minute(): void
    {
        $email = 'bruteforce-test@uns.ac.id';

        RateLimiter::clear(md5('login'.$email.'|127.0.0.1'));

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->postJson('/api/auth/login', [
                'email' => $email,
                'password' => 'Salah#123',
            ]);

            $this->assertNotEquals(429, $response->status(), "Percobaan ke-{$i} seharusnya belum kena rate limit.");
        }

        $blocked = $this->postJson('/api/auth/login', [
            'email' => $email,
            'password' => 'Salah#123',
        ]);

        $blocked->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('error.code', 'TOO_MANY_REQUESTS');
    }
}
