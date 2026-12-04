<?php

namespace App\Services;

use App\Exceptions\AuthException;
use App\Models\User;
use App\Notifications\KodeMfa;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * KF-01: login, MFA (OTP email) untuk Admin/Super Admin, batas percobaan, dan sesi.
 *
 * Alur:  login ──(peran tanpa MFA)──▶ token
 *          └──(Admin/Super Admin)──▶ mfa_token ──verify(kode)──▶ token
 */
class AuthService
{
    private static ?string $hashPalsu = null;

    public function login(string $email, string $password, Request $request): array
    {
        $email = Str::lower(trim($email));
        $kunci = 'login:'.$email.'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($kunci, (int) config('akses.login.maks_percobaan'))) {
            $detik = RateLimiter::availableIn($kunci);
            throw new AuthException("Terlalu banyak percobaan login. Coba lagi dalam {$detik} detik.", 429, ['Retry-After' => $detik]);
        }

        $user = User::where('email', $email)->first();

        // Hash.check tetap dijalankan walau email tidak ada -> waktu respons seragam (anti user-enumeration).
        $cocok = Hash::check($password, $user?->password ?? $this->hashPalsu());

        if (! $cocok || ! $user || $user->password === null) {
            RateLimiter::hit($kunci, (int) config('akses.login.tunggu_detik'));
            if ($user) {
                Auditor::catat('auth.login_gagal', $user, null, null, $user->id);
            }

            throw new AuthException('Email atau kata sandi salah.', 401);
        }

        if (! $user->aktif()) {
            throw new AuthException('Akun Anda belum aktif atau telah dinonaktifkan. Hubungi administrator.', 403);
        }

        RateLimiter::clear($kunci);

        return $user->wajibMfa() ? $this->mulaiMfa($user) : $this->terbitkanSesi($user, $request);
    }

    // ------------------------------------------------------------------ MFA

    public function verifikasiMfa(string $mfaToken, string $kode, Request $request): array
    {
        return Cache::lock('mfa-lock:'.$mfaToken, 5)->block(3, function () use ($mfaToken, $kode, $request) {
            $data = $this->ambilMfa($mfaToken);

            if ($data['percobaan'] >= (int) config('akses.mfa.maks_percobaan')) {
                Cache::forget($this->kunciMfa($mfaToken));
                throw new AuthException('Terlalu banyak kode yang salah. Silakan login ulang.', 429);
            }

            if (! hash_equals($data['kode'], $this->hashKode($kode))) {
                $data['percobaan']++;
                $this->simpanMfa($mfaToken, $data);
                throw new AuthException('Kode verifikasi salah.', 422);
            }

            Cache::forget($this->kunciMfa($mfaToken));

            $user = User::find($data['user_id']);
            if (! $user || ! $user->aktif()) {
                throw new AuthException('Akun tidak aktif.', 403);
            }

            return $this->terbitkanSesi($user, $request);
        });
    }

    public function kirimUlangMfa(string $mfaToken): array
    {
        return Cache::lock('mfa-lock:'.$mfaToken, 5)->block(3, function () use ($mfaToken) {
            $data = $this->ambilMfa($mfaToken);

            if (now()->timestamp - $data['dikirim_at'] < (int) config('akses.mfa.jeda_kirim_ulang_detik')) {
                throw new AuthException('Tunggu sebentar sebelum meminta kode baru.', 429);
            }
            if ($data['kirim_ulang'] >= (int) config('akses.mfa.maks_kirim_ulang')) {
                throw new AuthException('Batas kirim ulang kode tercapai. Silakan login ulang.', 429);
            }

            $menit = (int) config('akses.mfa.berlaku_menit');
            $kode = $this->buatKode();

            $data['kode'] = $this->hashKode($kode);
            $data['kirim_ulang']++;
            $data['percobaan'] = 0;
            $data['dikirim_at'] = now()->timestamp;
            $data['kedaluwarsa_at'] = now()->addMinutes($menit)->timestamp;
            $this->simpanMfa($mfaToken, $data);

            User::findOrFail($data['user_id'])->notify(new KodeMfa($kode, $menit));

            return ['mfa_required' => true, 'mfa_token' => $mfaToken, 'berlaku_detik' => $menit * 60];
        });
    }

    private function mulaiMfa(User $user): array
    {
        $id = (string) Str::uuid();
        $menit = (int) config('akses.mfa.berlaku_menit');
        $kode = $this->buatKode();

        $this->simpanMfa($id, [
            'user_id' => $user->id,
            'kode' => $this->hashKode($kode),
            'percobaan' => 0,
            'kirim_ulang' => 0,
            'dikirim_at' => now()->timestamp,
            'kedaluwarsa_at' => now()->addMinutes($menit)->timestamp,
        ]);

        $user->notify(new KodeMfa($kode, $menit));

        return [
            'mfa_required' => true,
            'mfa_token' => $id,
            'berlaku_detik' => $menit * 60,
            'email_tujuan' => Str::mask($user->email, '*', 1, max(strpos($user->email, '@') - 1, 1)),
        ];
    }

    private function ambilMfa(string $mfaToken): array
    {
        $data = Cache::get($this->kunciMfa($mfaToken));

        if (! $data) {
            throw new AuthException('Kode verifikasi tidak valid atau sudah kedaluwarsa. Silakan login ulang.', 422);
        }

        return $data;
    }

    private function simpanMfa(string $mfaToken, array $data): void
    {
        Cache::put($this->kunciMfa($mfaToken), $data, Carbon::createFromTimestamp($data['kedaluwarsa_at']));
    }

    private function kunciMfa(string $mfaToken): string
    {
        return 'mfa:'.$mfaToken;
    }

    private function buatKode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function hashKode(string $kode): string
    {
        return hash_hmac('sha256', $kode, (string) config('app.key'));
    }

    // ------------------------------------------------------------------ Sesi

    public function terbitkanSesi(User $user, Request $request): array
    {
        $berakhir = now()->addMinutes((int) config('akses.sesi.maks_menit'));
        $token = $user->createToken('api', ['*'], $berakhir);

        Cache::put('sesi:'.$token->accessToken->id, now()->timestamp, now()->addMinutes((int) config('akses.sesi.idle_menit')));

        $user->forceFill(['terakhir_login_at' => now(), 'terakhir_login_ip' => $request->ip()])->save();
        Auditor::catat('auth.login', $user, null, ['mfa' => $user->wajibMfa()], $user->id);

        return [
            'mfa_required' => false,
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $berakhir->toIso8601String(),
            'user' => $user,
        ];
    }

    public function logout(User $user): void
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            Cache::forget('sesi:'.$token->id);
            $token->delete();
        }

        Auditor::catat('auth.logout', $user, null, null, $user->id);
    }

    /** Cabut seluruh sesi user (logout semua perangkat, nonaktifkan akun, ganti peran, reset kata sandi). */
    public function cabutSemuaSesi(User $user, ?int $kecualiTokenId = null): void
    {
        $query = $user->tokens();
        if ($kecualiTokenId) {
            $query->where('id', '!=', $kecualiTokenId);
        }

        foreach ($query->pluck('id') as $id) {
            Cache::forget('sesi:'.$id);
        }
        $query->delete();
    }

    public function ubahPassword(User $user, string $passwordLama, string $passwordBaru): void
    {
        if (! Hash::check($passwordLama, (string) $user->password)) {
            throw new AuthException('Kata sandi saat ini salah.', 422);
        }

        $user->forceFill(['password' => $passwordBaru])->save();

        $token = $user->currentAccessToken();
        $this->cabutSemuaSesi($user, $token instanceof PersonalAccessToken ? $token->id : null);

        Auditor::catat('auth.ubah_password', $user, null, null, $user->id);
    }

    private function hashPalsu(): string
    {
        return self::$hashPalsu ??= Hash::make(Str::random(32));
    }
}
