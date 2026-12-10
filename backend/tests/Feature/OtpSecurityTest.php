<?php

namespace Tests\Feature;

use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class OtpSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_otp_flow_enforces_validity_single_use_and_expiration(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'bala@uns.ac.id',
            'password' => 'Password#2026',
            'is_active' => true,
        ]);

        // 1. Login tahap 1 mengirim OTP dan belum memberi token
        $loginRes = $this->postJson('/api/auth/login', [
            'email' => 'bala@uns.ac.id',
            'password' => 'Password#2026',
        ])->assertStatus(200)
          ->assertJsonPath('data.requires_otp', true);

        $sentCode = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$sentCode) {
            $sentCode = $mail->otpCode;
            return true;
        });

        // 2. Uji OTP salah -> wajib gagal 422
        $this->postJson('/api/auth/verify-otp', [
            'email' => 'bala@uns.ac.id',
            'otp' => '000000',
        ])->assertStatus(422)
          ->assertJsonPath('error.code', 'OTP_INVALID');

        // 3. Uji OTP valid -> sukses dapat token 200
        $this->postJson('/api/auth/verify-otp', [
            'email' => 'bala@uns.ac.id',
            'otp' => $sentCode,
        ])->assertStatus(200)
          ->assertJsonStructure(['data' => ['token', 'user']]);

        // 4. Uji penggunaan ulang OTP yang sama (Replay) -> wajib gagal 422 (Single-Use)
        $this->postJson('/api/auth/verify-otp', [
            'email' => 'bala@uns.ac.id',
            'otp' => $sentCode,
        ])->assertStatus(422);

        $this->travel(61)->seconds();

        // 5. Uji OTP kedaluwarsa -> wajib gagal 422 (OTP_EXPIRED)
        $this->postJson('/api/auth/login', [
            'email' => 'bala@uns.ac.id',
            'password' => 'Password#2026',
        ])->assertStatus(200);

        $expiredCode = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$expiredCode) {
            $expiredCode = $mail->otpCode;
            return true;
        });

        OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['expires_at' => now()->subMinute()]);

        $this->postJson('/api/auth/verify-otp', [
            'email' => 'bala@uns.ac.id',
            'otp' => $expiredCode,
        ])->assertStatus(422)
          ->assertJsonPath('error.code', 'OTP_EXPIRED');
    }
}