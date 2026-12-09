<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityLoggingTest extends TestCase
{
    use RefreshDatabase;

    public function test_authentication_failures_and_forbidden_requests_are_logged_for_super_admin(): void
    {
        $peserta = User::factory()->create([
            'email' => 'peserta.log@uns.ac.id',
            'password' => 'Password#2026',
            'role' => User::ROLE_PESERTA,
            'is_active' => true,
        ]);

        // 1. Uji pencatatan login gagal (401)
        $this->postJson('/api/auth/login', [
            'email' => 'peserta.log@uns.ac.id',
            'password' => 'Salah#999',
        ])->assertStatus(401);

        $this->assertDatabaseHas('security_logs', [
            'event_type' => 'login_failed',
            'email' => 'peserta.log@uns.ac.id',
            'status_code' => 401,
        ]);

        // 2. Uji pencatatan akses terlarang (403)
        $this->actingAs($peserta, 'sanctum')
            ->getJson('/api/admin/security-logs')
            ->assertStatus(403);

        $this->assertDatabaseHas('security_logs', [
            'event_type' => 'forbidden',
            'user_id' => $peserta->id,
            'status_code' => 403,
        ]);

        // 3. Uji Super Admin dapat memeriksa seluruh log (200)
        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/security-logs')
            ->assertStatus(200)
            ->assertJsonFragment(['event_type' => 'login_failed']);
    }
}