<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\Registration;
use App\Models\SecurityLog;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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