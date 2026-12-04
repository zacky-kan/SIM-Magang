<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\MfaRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthService;
use App\Support\PeranAkses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends ApiController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    /**
     * POST /auth/login
     * Sukses (tanpa MFA)  → { data: { token, token_type, expires_at, user, menu } }
     * Admin/Super Admin   → { data: { mfa_required: true, mfa_token, berlaku_detik, email_tujuan } }
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $hasil = $this->auth->login($request->validated('email'), $request->validated('password'), $request);

        return response()->json(['data' => $this->bungkus($hasil)]);
    }

    /** POST /auth/mfa/verify  { mfa_token, kode } → token */
    public function mfaVerify(MfaRequest $request): JsonResponse
    {
        $hasil = $this->auth->verifikasiMfa($request->validated('mfa_token'), $request->validated('kode'), $request);

        return response()->json(['data' => $this->bungkus($hasil)]);
    }

    /** POST /auth/mfa/resend  { mfa_token } */
    public function mfaResend(MfaRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->auth->kirimUlangMfa($request->validated('mfa_token'))]);
    }

    /** GET /auth/me — profil, peran, menu per peran (KF-01), dan info sesi */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();

        return response()->json(['data' => [
            'user' => (new UserResource($user->load('pegawai.instansi')))->resolve(),
            'menu' => PeranAkses::menu($user),
            'sesi' => [
                'berakhir_at' => $token instanceof PersonalAccessToken ? $token->expires_at?->toIso8601String() : null,
                'idle_menit' => (int) config('akses.sesi.idle_menit'),
            ],
        ]]);
    }

    /** POST /auth/logout — cabut token yang sedang dipakai */
    public function logout(Request $request): JsonResponse
    {
        $this->auth->logout($request->user());

        return response()->json(['message' => 'Anda telah keluar.']);
    }

    /** POST /auth/logout-all — keluar dari semua perangkat */
    public function logoutSemua(Request $request): JsonResponse
    {
        $this->auth->cabutSemuaSesi($request->user());

        return response()->json(['message' => 'Anda telah keluar dari semua perangkat.']);
    }

    /** POST /auth/change-password — sesi lain otomatis dicabut */
    public function ubahPassword(ChangePasswordRequest $request): JsonResponse
    {
        $this->auth->ubahPassword($request->user(), $request->validated('current_password'), $request->validated('password'));

        return response()->json(['message' => 'Kata sandi berhasil diubah. Sesi di perangkat lain telah dikeluarkan.']);
    }

    private function bungkus(array $hasil): array
    {
        if (isset($hasil['user'])) {
            $user = $hasil['user']->load('pegawai.instansi');
            $hasil['menu'] = PeranAkses::menu($user);
            $hasil['user'] = (new UserResource($user))->resolve();
        }

        return $hasil;
    }
}
