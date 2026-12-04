<?php

namespace App\Services;

use App\Enums\AkunStatus;
use App\Exceptions\AuthException;
use App\Models\Pegawai;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * KF-02: pengelolaan akun pengguna.
 * Super Admin membuat Admin (+ Keuangan, Instansi, Preseptor, Mahasiswa); Admin membuat Instansi, Preseptor, Mahasiswa.
 * Aturan "siapa boleh apa" ada di config/akses.php (dapat_dibuat_oleh) dan UserPolicy.
 * Akun TIDAK dihapus (dipakai banyak relasi & audit) — dinonaktifkan.
 */
class AkunService
{
    /** Peran yang memiliki baris profil pegawai. */
    private const PERAN_PEGAWAI = ['instansi', 'preseptor'];

    public function __construct(
        private readonly AktivasiService $aktivasi,
        private readonly AuthService $auth,
    ) {
    }

    /** @return array{0: User, 1: bool} [user, aktivasi_terkirim] */
    public function buat(User $actor, array $data): array
    {
        $user = DB::transaction(function () use ($actor, $data) {
            $user = new User(['name' => $data['name'], 'email' => $data['email']]); // tanpa kata sandi
            $user->forceFill(['status' => AkunStatus::MenungguAktivasi, 'dibuat_oleh' => $actor->id])->save();
            $user->assignRole($data['role']);

            if (in_array($data['role'], self::PERAN_PEGAWAI, true)) {
                Pegawai::create([
                    'user_id' => $user->id,
                    'instansi_id' => $data['role'] === 'instansi' ? ($data['instansi_id'] ?? null) : null,
                    'nip' => $data['nip'] ?? null,
                    'jabatan' => $data['jabatan'] ?? null,
                ]);
            }

            Auditor::catat('akun.buat', $user, null, ['email' => $user->email, 'peran' => $data['role']]);

            return $user;
        });

        $terkirim = $this->aktivasi->kirim($user);

        return [$user->load(['roles', 'pegawai.instansi']), $terkirim];
    }

    public function perbarui(User $target, array $data): User
    {
        return DB::transaction(function () use ($target, $data) {
            $sebelum = ['name' => $target->name, 'email' => $target->email];

            if (isset($data['email']) && $data['email'] !== $target->email) {
                if ($target->status !== AkunStatus::MenungguAktivasi) {
                    throw new AuthException('Email hanya dapat diubah sebelum akun diaktifkan.', 422);
                }
                $target->email = $data['email'];
            }
            if (isset($data['name'])) {
                $target->name = $data['name'];
            }
            $target->save();

            $profil = array_intersect_key($data, array_flip(['nip', 'jabatan', 'instansi_id']));
            if ($profil !== [] && $target->hasAnyRole(self::PERAN_PEGAWAI)) {
                if (! $target->hasRole('instansi')) {
                    unset($profil['instansi_id']);
                }
                Pegawai::updateOrCreate(['user_id' => $target->id], $profil);
            }

            Auditor::catat('akun.ubah', $target, $sebelum, ['name' => $target->name, 'email' => $target->email]);

            return $target->load(['roles', 'pegawai.instansi']);
        });
    }

    public function ubahPeran(User $actor, User $target, array $peranBaru, ?int $instansiId): User
    {
        if ($actor->is($target)) {
            throw new AuthException('Anda tidak dapat mengubah peran akun sendiri.', 403);
        }

        if (in_array('instansi', $peranBaru, true) && ! $instansiId && ! $target->instansiId()) {
            throw ValidationException::withMessages(['instansi_id' => ['instansi_id wajib untuk peran instansi.']]);
        }

        return DB::transaction(function () use ($target, $peranBaru, $instansiId) {
            $sebelum = $target->getRoleNames()->all();

            $target->syncRoles($peranBaru);

            if ($target->hasAnyRole(self::PERAN_PEGAWAI)) {
                $pegawai = Pegawai::firstOrNew(['user_id' => $target->id]);
                if ($instansiId && $target->hasRole('instansi')) {
                    $pegawai->instansi_id = $instansiId;
                }
                $pegawai->save();
            }

            // Hak akses berubah -> sesi lama dicabut agar login ulang (termasuk kewajiban MFA yang baru).
            $this->auth->cabutSemuaSesi($target);

            Auditor::catat('akun.ubah_peran', $target, ['peran' => $sebelum], ['peran' => $peranBaru]);

            return $target->load(['roles', 'pegawai.instansi']);
        });
    }

    public function nonaktifkan(User $actor, User $target): User
    {
        if ($actor->is($target)) {
            throw new AuthException('Anda tidak dapat menonaktifkan akun sendiri.', 403);
        }

        $sebelum = $target->status->value;
        $target->forceFill(['status' => AkunStatus::Nonaktif])->save();
        $this->auth->cabutSemuaSesi($target);

        Auditor::catat('akun.nonaktif', $target, ['status' => $sebelum], ['status' => AkunStatus::Nonaktif->value]);

        return $target->load(['roles', 'pegawai.instansi']);
    }

    public function aktifkanKembali(User $target): User
    {
        // Akun yang belum pernah membuat kata sandi kembali ke "menunggu aktivasi" (kirim ulang tautan).
        $status = $target->password !== null ? AkunStatus::Aktif : AkunStatus::MenungguAktivasi;

        $sebelum = $target->status->value;
        $target->forceFill(['status' => $status])->save();

        Auditor::catat('akun.aktif_kembali', $target, ['status' => $sebelum], ['status' => $status->value]);

        return $target->load(['roles', 'pegawai.instansi']);
    }

    public function kirimUlangAktivasi(User $target): bool
    {
        if ($target->status !== AkunStatus::MenungguAktivasi) {
            throw new AuthException('Akun ini sudah diaktifkan atau tidak berstatus menunggu aktivasi.', 409);
        }

        $terkirim = $this->aktivasi->kirim($target);
        Auditor::catat('akun.kirim_ulang_aktivasi', $target, null, ['terkirim' => $terkirim]);

        return $terkirim;
    }
}
