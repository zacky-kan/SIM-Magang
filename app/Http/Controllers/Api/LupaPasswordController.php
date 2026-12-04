<?php

namespace App\Http\Controllers\Api;

use App\Enums\AkunStatus;
use App\Exceptions\AuthException;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Services\Auditor;
use App\Services\AuthService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Password;

class LupaPasswordController extends ApiController
{
    public function __construct(private readonly AuthService $auth)
    {
    }

    /**
     * POST /auth/forgot-password { email }
     * Respons SELALU sama, ada/tidaknya email tidak terungkap (anti user-enumeration).
     * Hanya akun berstatus aktif yang dikirimi tautan (akun belum aktif memakai tautan aktivasi).
     */
    public function kirimTautan(ForgotPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if ($user && $user->status === AkunStatus::Aktif) {
            Password::sendResetLink(['email' => $user->email]);
        }

        return response()->json(['message' => 'Jika email terdaftar, tautan reset kata sandi telah dikirim.']);
    }

    /** POST /auth/reset-password { token, email, password, password_confirmation } */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || $user->status !== AkunStatus::Aktif) {
            throw new AuthException('Tautan reset tidak valid atau sudah kedaluwarsa.', 422);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => $password])->save();
                $this->auth->cabutSemuaSesi($user);   // semua sesi lama dicabut
                Auditor::catat('auth.reset_password', $user, null, null, $user->id);
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw new AuthException('Tautan reset tidak valid atau sudah kedaluwarsa.', 422);
        }

        return response()->json(['message' => 'Kata sandi berhasil diubah. Silakan login.']);
    }
}
