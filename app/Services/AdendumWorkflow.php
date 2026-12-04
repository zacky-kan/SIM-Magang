<?php

namespace App\Services;

use App\Enums\JenisAdendum;
use App\Enums\PengajuanStatus;
use App\Exceptions\AlurException;
use App\Models\Adendum;
use App\Models\Pengajuan;
use App\Models\PengajuanRiwayat;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Adendum (KF-21): perubahan atas pengajuan yang sudah disetujui.
 * Alur status sama dengan pengajuan: diajukan → (perlu_revisi) → menunggu_persetujuan → disetujui | ditolak.
 * Saat disetujui, perubahan diterapkan ke pengajuan, versi naik, dan snapshot dicatat di riwayat.
 */
class AdendumWorkflow
{
    private const AKTIF = [
        PengajuanStatus::Diajukan,
        PengajuanStatus::PerluRevisi,
        PengajuanStatus::MenungguPersetujuan,
    ];

    public function ajukan(Pengajuan $pengajuan, User $user, array $data, UploadedFile $surat): Adendum
    {
        return DB::transaction(function () use ($pengajuan, $user, $data, $surat) {
            $p = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);

            if ($p->status !== PengajuanStatus::Disetujui) {
                throw new AlurException('Adendum hanya dapat diajukan untuk pengajuan yang sudah disetujui.');
            }

            $batas = $p->tgl_mulai->copy()->subDays((int) config('pengajuan.adendum_batas_hari'));
            if (today()->gt($batas)) {
                throw new AlurException('Batas waktu pengajuan adendum telah terlewat.');
            }

            if ($p->adendum()->whereIn('status', array_map(fn ($s) => $s->value, self::AKTIF))->exists()) {
                throw new AlurException('Masih ada adendum yang sedang diproses untuk pengajuan ini.');
            }

            $adendum = Adendum::create([
                'pengajuan_id' => $p->id,
                'diajukan_oleh' => $user->id,
                'jenis_perubahan' => $data['jenis_perubahan'],
                'keterangan' => $data['keterangan'],
                'tgl_mulai_baru' => $data['tgl_mulai_baru'] ?? null,
                'tgl_selesai_baru' => $data['tgl_selesai_baru'] ?? null,
                'peserta_baru' => $data['peserta_baru'] ?? null,
                'surat_path' => $surat->store("pengajuan/{$p->id}/adendum", config('pengajuan.disk')),
                'surat_nama' => $surat->getClientOriginalName(),
            ])->refresh();

            Auditor::catat('adendum.ajukan', $adendum, null, ['status' => $adendum->status->value]);
            Notifier::kirim(Notifier::peran('admin'), "Adendum baru untuk {$p->nomor}", $adendum->keterangan, 'adendum', $adendum->id);

            return $adendum;
        });
    }

    /** Instansi memperbaiki adendum yang berstatus Perlu Revisi. */
    public function revisi(Adendum $adendum, User $user, array $data, ?UploadedFile $surat): Adendum
    {
        return DB::transaction(function () use ($adendum, $user, $data, $surat) {
            $a = Adendum::query()->lockForUpdate()->findOrFail($adendum->id);
            $this->harusStatus($a, [PengajuanStatus::PerluRevisi], 'dikirim ulang');

            if ($a->batas_revisi && today()->gt($a->batas_revisi)) {
                throw new AlurException('Batas waktu perbaikan adendum telah terlewat.');
            }

            $isi = array_filter([
                'keterangan' => $data['keterangan'] ?? null,
                'tgl_mulai_baru' => $data['tgl_mulai_baru'] ?? null,
                'tgl_selesai_baru' => $data['tgl_selesai_baru'] ?? null,
                'peserta_baru' => $data['peserta_baru'] ?? null,
            ], fn ($v) => $v !== null);

            if ($surat) {
                $isi['surat_path'] = $surat->store("pengajuan/{$a->pengajuan_id}/adendum", config('pengajuan.disk'));
                $isi['surat_nama'] = $surat->getClientOriginalName();
            }

            $a->forceFill($isi + [
                'status' => PengajuanStatus::Diajukan,
                'catatan_revisi' => null,
                'batas_revisi' => null,
            ])->save();

            Auditor::catat('adendum.revisi', $a, ['status' => 'perlu_revisi'], ['status' => 'diajukan']);
            Notifier::kirim(Notifier::peran('admin'), "Adendum {$a->pengajuan->nomor} diperbaiki", null, 'adendum', $a->id);

            return $a;
        });
    }

    public function verifikasi(Adendum $adendum, User $admin, string $hasil, ?string $catatan, ?string $batasRevisi): Adendum
    {
        return DB::transaction(function () use ($adendum, $admin, $hasil, $catatan, $batasRevisi) {
            $a = Adendum::query()->lockForUpdate()->findOrFail($adendum->id);
            $this->harusStatus($a, [PengajuanStatus::Diajukan], 'diverifikasi');

            $extra = ['diverifikasi_oleh' => $admin->id, 'diverifikasi_at' => now()];

            if ($hasil === 'lengkap') {
                $a->forceFill($extra + ['status' => PengajuanStatus::MenungguPersetujuan])->save();
                $penerima = Notifier::peran('super_admin');
            } else {
                $a->forceFill($extra + [
                    'status' => PengajuanStatus::PerluRevisi,
                    'catatan_revisi' => $catatan,
                    'batas_revisi' => $batasRevisi,
                ])->save();
                $penerima = Notifier::user($a->diajukan_oleh);
            }

            Auditor::catat('adendum.verifikasi', $a, ['status' => 'diajukan'], ['status' => $a->status->value]);
            Notifier::kirim($penerima, "Adendum {$a->pengajuan->nomor}: {$a->status->label()}", $catatan, 'adendum', $a->id);

            return $a;
        });
    }

    public function putuskan(Adendum $adendum, User $superAdmin, string $keputusan, ?string $alasan): Adendum
    {
        return DB::transaction(function () use ($adendum, $superAdmin, $keputusan, $alasan) {
            $a = Adendum::query()->lockForUpdate()->findOrFail($adendum->id);
            $this->harusStatus($a, [PengajuanStatus::MenungguPersetujuan], 'diputuskan');

            $extra = ['diputuskan_oleh' => $superAdmin->id, 'diputuskan_at' => now()];

            if ($keputusan === 'setuju') {
                $a->forceFill($extra + ['status' => PengajuanStatus::Disetujui])->save();
                $this->terapkan($a, $superAdmin);
            } else {
                $a->forceFill($extra + ['status' => PengajuanStatus::Ditolak, 'alasan_penolakan' => $alasan])->save();
            }

            Auditor::catat('adendum.keputusan', $a, ['status' => 'menunggu_persetujuan'], ['status' => $a->status->value]);
            Notifier::kirim(
                Notifier::user($a->diajukan_oleh)->merge(Notifier::peran('admin')),
                "Adendum {$a->pengajuan->nomor}: {$a->status->label()}",
                $alasan,
                'adendum',
                $a->id
            );

            return $a;
        });
    }

    public function unduhSurat(Adendum $a)
    {
        return Storage::disk(config('pengajuan.disk'))->download($a->surat_path, $a->surat_nama);
    }

    // ------------------------------------------------------------------ helper

    private function terapkan(Adendum $a, User $user): void
    {
        $p = Pengajuan::query()->lockForUpdate()->findOrFail($a->pengajuan_id);

        if ($a->jenis_perubahan === JenisAdendum::UbahWaktu) {
            $p->forceFill([
                'tgl_mulai' => $a->tgl_mulai_baru,
                'tgl_selesai' => $a->tgl_selesai_baru,
            ]);
        }

        if ($a->jenis_perubahan === JenisAdendum::TambahPeserta) {
            foreach ($a->peserta_baru ?? [] as $row) {
                $peserta = Peserta::updateOrCreate(
                    ['instansi_id' => $p->instansi_id, 'nim' => $row['nim']],
                    [
                        'nama' => $row['nama'],
                        'prodi' => $row['prodi'] ?? null,
                        'email' => $row['email'] ?? null,
                        'no_hp' => $row['no_hp'] ?? null,
                    ]
                );
                $p->peserta()->syncWithoutDetaching([$peserta->id => ['status' => 'terdaftar']]);
            }
        }

        $p->forceFill(['versi' => $p->versi + 1])->save();

        PengajuanRiwayat::catat($p, 'adendum_diterapkan', $p->status->value, $p->status->value, $user->id, "Adendum #{$a->id}: {$a->keterangan}");
    }

    /** @param PengajuanStatus[] $boleh */
    private function harusStatus(Adendum $a, array $boleh, string $aksi): void
    {
        if (! in_array($a->status, $boleh, true)) {
            throw new AlurException("Adendum berstatus '{$a->status->label()}' sehingga tidak dapat {$aksi}.");
        }
    }
}
