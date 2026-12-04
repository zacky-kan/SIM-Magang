<?php

namespace App\Policies;

use App\Models\Pengajuan;
use App\Models\User;

/**
 * Policy hanya menjawab "SIAPA boleh" (peran + kepemilikan).
 * Pertanyaan "STATUS-nya boleh?" dijawab PengajuanWorkflow (HTTP 409 bila tidak valid).
 */
class PengajuanPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin', 'keuangan', 'instansi']);
    }

    public function view(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasAnyRole(['admin', 'super_admin', 'keuangan']) || $this->milikInstansi($user, $pengajuan);
    }

    public function create(User $user): bool
    {
        return $user->hasRole('instansi') && $user->instansiId() !== null;
    }

    /** Instansi pemilik: ubah data, kelola dokumen/peserta, submit, ajukan adendum, unggah bukti bayar. */
    public function kelola(User $user, Pengajuan $pengajuan): bool
    {
        return $this->milikInstansi($user, $pengajuan);
    }

    public function verifikasi(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole('admin');
    }

    public function putuskan(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole('super_admin');
    }

    private function milikInstansi(User $user, Pengajuan $pengajuan): bool
    {
        return $user->hasRole('instansi')
            && $user->instansiId() !== null
            && $user->instansiId() === (int) $pengajuan->instansi_id;
    }
}
