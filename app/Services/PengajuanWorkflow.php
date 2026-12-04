<?php

namespace App\Services;

use App\Enums\JenisDokumen;
use App\Enums\PengajuanStatus;
use App\Exceptions\AlurException;
use App\Models\Pengajuan;
use App\Models\PengajuanRiwayat;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * State machine pengajuan:
 *
 *   draft ──submit──▶ diajukan ──verifikasi(lengkap)──▶ menunggu_persetujuan ──keputusan──▶ disetujui | ditolak
 *                        │
 *                        └─verifikasi(revisi)─▶ perlu_revisi ──revisi──▶ diajukan (versi + 1)
 */
class PengajuanWorkflow
{
    public function submit(Pengajuan $pengajuan, User $user): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $user) {
            $p = $this->kunci($pengajuan);
            $this->harusStatus($p, [PengajuanStatus::Draft], 'diajukan');
            $this->validasiKelengkapan($p);

            return $this->pindah($p, $user, PengajuanStatus::Diajukan, 'submit', null, ['diajukan_at' => now()]);
        });
    }

    /** Instansi mengunggah ulang dokumen setelah "Perlu Revisi", lalu mengirim ulang. */
    public function revisi(Pengajuan $pengajuan, User $user): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $user) {
            $p = $this->kunci($pengajuan);
            $this->harusStatus($p, [PengajuanStatus::PerluRevisi], 'dikirim ulang');

            if ($p->batas_revisi && today()->gt($p->batas_revisi)) {
                throw new AlurException('Batas waktu pengunggahan ulang dokumen telah terlewat.');
            }
            $this->validasiKelengkapan($p);

            return $this->pindah($p, $user, PengajuanStatus::Diajukan, 'revisi', null, [
                'versi' => $p->versi + 1,
                'catatan_revisi' => null,
                'batas_revisi' => null,
                'diajukan_at' => now(),
            ]);
        });
    }

    /** Admin: $hasil = 'lengkap' | 'perlu_revisi'. */
    public function verifikasi(Pengajuan $pengajuan, User $admin, string $hasil, ?string $catatan, ?string $batasRevisi): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $admin, $hasil, $catatan, $batasRevisi) {
            $p = $this->kunci($pengajuan);
            $this->harusStatus($p, [PengajuanStatus::Diajukan], 'diverifikasi');

            $extra = ['diverifikasi_oleh' => $admin->id, 'diverifikasi_at' => now()];

            if ($hasil === 'lengkap') {
                return $this->pindah($p, $admin, PengajuanStatus::MenungguPersetujuan, 'verifikasi_lengkap', $catatan, $extra);
            }

            return $this->pindah($p, $admin, PengajuanStatus::PerluRevisi, 'verifikasi_revisi', $catatan, $extra + [
                'catatan_revisi' => $catatan,
                'batas_revisi' => $batasRevisi,
            ]);
        });
    }

    /** Super Admin (atas nama / delegasi Direktur): $keputusan = 'setuju' | 'tolak'. */
    public function putuskan(Pengajuan $pengajuan, User $superAdmin, string $keputusan, ?string $alasan): Pengajuan
    {
        return DB::transaction(function () use ($pengajuan, $superAdmin, $keputusan, $alasan) {
            $p = $this->kunci($pengajuan);
            $this->harusStatus($p, [PengajuanStatus::MenungguPersetujuan], 'diputuskan');

            $extra = ['diputuskan_oleh' => $superAdmin->id, 'diputuskan_at' => now()];

            if ($keputusan === 'setuju') {
                return $this->pindah($p, $superAdmin, PengajuanStatus::Disetujui, 'disetujui', $alasan, $extra);
            }

            return $this->pindah($p, $superAdmin, PengajuanStatus::Ditolak, 'ditolak', $alasan, $extra + [
                'alasan_penolakan' => $alasan,
            ]);
        });
    }

    // ------------------------------------------------------------------ helper

    /** Pastikan pengajuan masih bisa diubah isinya (dipakai controller dokumen/peserta/update). */
    public function pastikanBisaDiedit(Pengajuan $p): void
    {
        if (! $p->status->bisaDiedit()) {
            throw new AlurException("Pengajuan berstatus '{$p->status->label()}' sehingga tidak dapat diubah.");
        }
    }

    private function kunci(Pengajuan $pengajuan): Pengajuan
    {
        return Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);
    }

    /** @param PengajuanStatus[] $boleh */
    private function harusStatus(Pengajuan $p, array $boleh, string $aksi): void
    {
        if (! in_array($p->status, $boleh, true)) {
            throw new AlurException("Pengajuan berstatus '{$p->status->label()}' sehingga tidak dapat {$aksi}.");
        }
    }

    private function validasiKelengkapan(Pengajuan $p): void
    {
        $galat = [];

        $ada = $p->dokumenAktif()->get()->map(fn ($d) => $d->jenis->value)->all();
        $kurang = array_filter(
            JenisDokumen::wajib(),
            fn (JenisDokumen $j) => ! in_array($j->value, $ada, true)
        );
        if ($kurang) {
            $galat['dokumen'] = ['Dokumen wajib belum lengkap: '.implode(', ', array_map(fn ($j) => $j->label(), $kurang)).'.'];
        }

        if ($p->peserta()->count() === 0) {
            $galat['peserta'] = ['Minimal satu peserta harus didaftarkan.'];
        }

        if (! $p->instansi->punyaMouAktif()) {
            $galat['mou'] = ['Instansi belum memiliki MoU yang masih berlaku.'];
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }
    }

    private function pindah(Pengajuan $p, User $user, PengajuanStatus $ke, string $aksi, ?string $catatan, array $extra = []): Pengajuan
    {
        $dari = $p->status;

        $p->forceFill($extra + ['status' => $ke])->save();

        PengajuanRiwayat::catat($p, $aksi, $dari->value, $ke->value, $user->id, $catatan);
        Auditor::catat("pengajuan.$aksi", $p, ['status' => $dari->value], ['status' => $ke->value, 'versi' => $p->versi]);
        $this->beritahu($p, $ke, $catatan);

        return $p->load(['instansi', 'dokumenAktif', 'peserta']);
    }

    private function beritahu(Pengajuan $p, PengajuanStatus $ke, ?string $catatan): void
    {
        $penerima = match ($ke) {
            PengajuanStatus::Diajukan => Notifier::peran('admin'),
            PengajuanStatus::MenungguPersetujuan => Notifier::peran('super_admin'),
            PengajuanStatus::Disetujui => Notifier::user($p->dibuat_oleh)->merge(Notifier::peran('admin')),
            PengajuanStatus::PerluRevisi, PengajuanStatus::Ditolak => Notifier::user($p->dibuat_oleh),
            default => collect(),
        };

        Notifier::kirim($penerima, "Pengajuan {$p->nomor}: {$ke->label()}", $catatan, 'pengajuan', $p->id);
    }
}
