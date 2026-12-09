<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Mail\OtpCodeMail;
use App\Models\OtpCode;
use App\Models\Registration;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    use ApiResponse;

    /** Buat akun peserta. Sama untuk semua orang; Umum/Mahasiswa dipilih saat mendaftar event. */
    public function register(RegisterRequest $request): JsonResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'],
            'password' => $data['password'], // di-hash otomatis oleh cast 'hashed' di model User
            'role' => User::ROLE_PESERTA,
            'is_active' => true,
        ]);

        $uaAbility = 'ua:'.hash('sha256', (string) $request->userAgent());
        $token = $user->createToken('web', ['*', $uaAbility])->plainTextToken;

        return $this->ok([
            'token' => $token,
            'user' => new UserResource($user),
        ], 201);
    }

    /** Satu login untuk semua peran (email dan kata sandi). */
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->input('email'))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            SecurityLog::record(
                'login_failed',
                'Percobaan login gagal: email atau kata sandi salah.',
                $request,
                $user?->id,
                (string) $request->input('email'),
                401
            );
            throw new ApiException('INVALID_CREDENTIALS', 'Email atau kata sandi salah.', 401);
        }

        if (! $user->is_active) {
            SecurityLog::record(
                'forbidden',
                'Percobaan login pada akun yang dinonaktifkan.',
                $request,
                $user->id,
                $user->email,
                403
            );
            throw new ApiException('FORBIDDEN', 'Akun ini dinonaktifkan. Hubungi admin BEM SV.', 403);
        }

        $this->issueAndSendOtp($user);

        return $this->ok([
            'requires_otp' => true,
            'email' => $user->email,
            'expires_in_seconds' => 300,
            'message' => 'Kode OTP 6 digit telah dikirim ke email Anda (berlaku 5 menit).',
        ]);
    }

    /** Tahap 2 Login: Verifikasi OTP (cek masa berlaku & sekali pakai), lalu terbitkan token. */
    public function verifyOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'otp' => ['required', 'digits:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $user = User::where('email', $data['email'])->first();

        if (! $user) {
            throw new ApiException('OTP_INVALID', 'Kode OTP tidak valid.', 422);
        }

        $otpRecord = OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $otpRecord) {
            throw new ApiException('OTP_INVALID', 'Tidak ada kode OTP aktif atau kode sudah digunakan.', 422);
        }

        if ($otpRecord->isExpired()) {
            $otpRecord->update(['used_at' => now()]);
            throw new ApiException('OTP_EXPIRED', 'Kode OTP telah kedaluwarsa. Silakan kirim ulang OTP.', 422);
        }

        if (! $otpRecord->matches($data['otp'])) {
            $otpRecord->increment('attempts');

            if ($otpRecord->attempts >= 5) {
                $otpRecord->update(['used_at' => now()]);
                throw new ApiException('OTP_LOCKED', 'Terlalu banyak percobaan salah. Silakan minta kode OTP baru.', 422);
            }

            throw new ApiException('OTP_INVALID', 'Kode OTP salah.', 422);
        }

        // Tandai sudah dipakai agar tidak bisa dipakai ulang (Single-Use)
        $otpRecord->update(['used_at' => now()]);

        SecurityLog::record(
            'login_success',
            "Pengguna berhasil masuk ({$user->role}).",
            $request,
            $user->id,
            $user->email,
            200
        );

        $uaAbility = 'ua:'.hash('sha256', (string) $request->userAgent());
        $token = $user->createToken('web', ['*', $uaAbility])->plainTextToken;

        return $this->ok([
            'token' => $token,
            'user' => new UserResource($user),
        ]);
    }

    /** Kirim ulang OTP baru dan hanguskan OTP sebelumnya. */
    public function resendOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $data['email'])->first();

        if ($user && $user->is_active) {
            $this->issueAndSendOtp($user);
        }

        return $this->ok([
            'expires_in_seconds' => 300,
            'message' => 'Kode OTP baru telah dikirim ke email Anda.',
        ]);
    }

    private function issueAndSendOtp(User $user): void
    {
        // Hanguskan semua OTP lama milik user yang belum terpakai
        OtpCode::where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $plainOtp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        OtpCode::create([
            'user_id' => $user->id,
            'code_hash' => hash('sha256', $plainOtp),
            'expires_at' => now()->addMinutes(5),
            'created_at' => now(),
        ]);

        Mail::to($user->email)->send(new OtpCodeMail($user->name, $plainOtp, 5));
    }

    /**
     * Data akun yang sedang login. Untuk peserta, ikut dikirim NIM dan prodi dari pendaftaran
     * Mahasiswa terakhir supaya form konfirmasi pendaftaran bisa terisi otomatis.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user();

        $defaults = null;
        if ($user->role === User::ROLE_PESERTA) {
            $last = Registration::query()
                ->where('user_id', $user->id)
                ->where('participant_type', Registration::TYPE_MAHASISWA)
                ->latest('id')
                ->first();

            $defaults = $last ? ['nim' => $last->nim, 'study_program_id' => $last->study_program_id] : null;
        }

        return $this->ok([
            'user' => new UserResource($user),
            'registration_defaults' => $defaults,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $request->user();
        SecurityLog::record('logout', 'Pengguna keluar dari sesi.', $request, $user?->id, $user?->email, 200);

        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->ok(null);
    }

    public function logoutAll(Request $request): JsonResponse
    {
        $request->user()->tokens()->delete();

        return $this->ok(['message' => 'Seluruh sesi pada semua perangkat telah diakhiri.']);
    }
}