<?php

namespace App\Services;

use App\Enums\AkunStatus;
use App\Exceptions\AuthException;
use App\Models\AktivasiToken;
use App\Models\User;
use App\Notifications\AktivasiAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * KF-02: aktivasi akun lewat tautan SEKALI PAKAI & BERBATAS WAKTU; pengguna membuat kata sandi sendiri,
 * sehingga kata sandi tidak diketahui pihak rumah sakit.
 * Token asli hanya ada di email; di database hanya disimpan hash SHA-256.
 */
class AktivasiService
{
    /** Buat token baru (token lama yang belum dipakai dibatalkan). Mengembalikan token asli. */
    public function buatToken(User $user): string
    {
        AktivasiToken::where('user_id', $user->id)->whereNull('used_at')->delete();

        $asli = Str::random(64);

        AktivasiToken::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $asli),
            'expires_at' => now()->addHours((int) config('akses.aktivasi.berlaku_jam')),
        ]);

        return $asli;
    }

    /** Kirim email aktivasi. Mengembalikan false bila email gagal terkirim (akun tetap dibuat, bisa dikirim ulang). */
    public function kirim(User $user): bool
    {
        $asli = $this->buatToken($user);

        try {
            $user->notify(new AktivasiAkun($asli, (int) config('akses.aktivasi.berlaku_jam')));

            return true;
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
    }

    /** Validasi token untuk halaman aktivasi di frontend. */
    public function cek(string $tokenAsli): AktivasiToken
    {
        $token = AktivasiToken::with('user')->where('token_hash', hash('sha256', $tokenAsli))->first();

        $this->pastikanBerlaku($token);

        return $token;
    }

    public function aktifkan(string $tokenAsli, string $password): User
    {
        return DB::transaction(function () use ($tokenAsli, $password) {
            $token = AktivasiToken::query()
                ->lockForUpdate()
                ->where('token_hash', hash('sha256', $tokenAsli))
                ->first();

            $this->pastikanBerlaku($token);

            $user = $token->user;

            $user->forceFill([
                'password' => $password,
                'status' => AkunStatus::Aktif,
                'email_verified_at' => now(),
                'diaktifkan_at' => now(),
            ])->save();

            $token->forceFill(['used_at' => now()])->save();

            Auditor::catat('akun.aktivasi', $user, ['status' => AkunStatus::MenungguAktivasi->value], ['status' => AkunStatus::Aktif->value], $user->id);

            return $user;
        });
    }

    private function pastikanBerlaku(?AktivasiToken $token): void
    {
        if (! $token
            || $token->used_at !== null
            || $token->expires_at->isPast()
            || $token->user->status !== AkunStatus::MenungguAktivasi) {
            throw new AuthException('Tautan aktivasi tidak valid, sudah dipakai, atau kedaluwarsa. Minta administrator mengirim ulang.', 422);
        }
    }
}
