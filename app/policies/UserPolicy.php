<?php

namespace App\Policies;

use App\Models\User;
use App\Support\PeranAkses;

/**
 * Hierarki pengelolaan akun (config/akses.php → dapat_dibuat_oleh):
 *   Super Admin → Admin, Keuangan, Instansi, Preseptor, Mahasiswa
 *   Admin       → Instansi, Preseptor, Mahasiswa
 */
class UserPolicy
{
    public function viewAny(User $actor): bool
    {
        return $actor->hasAnyRole(['super_admin', 'admin']);
    }

    public function view(User $actor, User $target): bool
    {
        return $actor->hasRole('super_admin') || PeranAkses::bisaMengelola($actor, $target);
    }

    /** Membuat akun dengan peran tertentu. */
    public function buat(User $actor, string $peran): bool
    {
        return in_array($peran, PeranAkses::dapatDibuatOleh($actor), true);
    }

    /** Ubah data, kirim ulang aktivasi, nonaktifkan/aktifkan kembali. */
    public function update(User $actor, User $target): bool
    {
        return PeranAkses::bisaMengelola($actor, $target);
    }

    /** Menetapkan peran: target harus bisa dikelola DAN semua peran baru boleh ditetapkan actor. */
    public function ubahPeran(User $actor, User $target, array $peranBaru): bool
    {
        return PeranAkses::bisaMengelola($actor, $target)
            && array_diff($peranBaru, PeranAkses::dapatDibuatOleh($actor)) === [];
    }
}
