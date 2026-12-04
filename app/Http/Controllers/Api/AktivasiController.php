<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\AktivasiRequest;
use App\Services\AktivasiService;
use Illuminate\Http\JsonResponse;

class AktivasiController extends ApiController
{
    public function __construct(private readonly AktivasiService $aktivasi)
    {
    }

    /** POST /auth/activate/check { token } — untuk halaman aktivasi di frontend (token di body, bukan URL, agar tidak masuk log) */
    public function cek(AktivasiRequest $request): JsonResponse
    {
        $token = $this->aktivasi->cek($request->validated('token'));

        return response()->json(['data' => [
            'nama' => $token->user->name,
            'email' => $token->user->email,
            'peran' => $token->user->getRoleNames()->values(),
            'berlaku_sampai' => $token->expires_at->toIso8601String(),
        ]]);
    }

    /** POST /auth/activate { token, password, password_confirmation } — tautan hangus setelah dipakai */
    public function aktifkan(AktivasiRequest $request): JsonResponse
    {
        $this->aktivasi->aktifkan($request->validated('token'), $request->validated('password'));

        return response()->json(['message' => 'Akun berhasil diaktifkan. Silakan login dengan kata sandi baru Anda.']);
    }
}
