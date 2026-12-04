<?php

namespace App\Services;

use App\Enums\PengajuanStatus;
use App\Enums\StatusPembayaran;
use App\Enums\StatusTagihan;
use App\Exceptions\AlurException;
use App\Models\Pembayaran;
use App\Models\Pengajuan;
use App\Models\Tagihan;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * KF-07: tagihan → bukti bayar (instansi) → verifikasi (Admin) → rekonsiliasi (Keuangan, maks. 1 bulan).
 * Penjadwalan dapat berjalan setelah Admin menyatakan bukti VALID, tanpa menunggu rekonsiliasi.
 */
class PembayaranService
{
    public function terbitkanTagihan(Pengajuan $pengajuan, User $admin, array $data): Tagihan
    {
        return DB::transaction(function () use ($pengajuan, $admin, $data) {
            $p = Pengajuan::query()->lockForUpdate()->findOrFail($pengajuan->id);

            if ($p->status !== PengajuanStatus::Disetujui) {
                throw new AlurException('Tagihan hanya dapat diterbitkan untuk pengajuan yang sudah disetujui.');
            }
            if ($p->tagihan()->exists()) {
                throw new AlurException('Tagihan untuk pengajuan ini sudah diterbitkan.');
            }

            $tagihan = Tagihan::create([
                'pengajuan_id' => $p->id,
                'nominal' => $data['nominal'],
                'jatuh_tempo' => $data['jatuh_tempo'] ?? null,
                'rekening_tujuan' => $data['rekening_tujuan'],
                'keterangan' => $data['keterangan'] ?? null,
                'diterbitkan_oleh' => $admin->id,
            ])->refresh();

            Auditor::catat('tagihan.terbit', $tagihan, null, ['nominal' => $tagihan->nominal, 'status' => $tagihan->status->value]);
            Notifier::kirim(Notifier::user($p->dibuat_oleh), "Tagihan {$tagihan->nomor} diterbitkan", null, 'tagihan', $tagihan->id);

            return $tagihan;
        });
    }

    public function unggahBukti(Tagihan $tagihan, User $user, array $data, UploadedFile $bukti): Pembayaran
    {
        return DB::transaction(function () use ($tagihan, $user, $data, $bukti) {
            $t = Tagihan::query()->lockForUpdate()->findOrFail($tagihan->id);

            if ($t->status !== StatusTagihan::BelumDibayar) {
                throw new AlurException("Tagihan berstatus '{$t->status->value}' sehingga tidak dapat menerima bukti pembayaran baru.");
            }

            $bayar = Pembayaran::create([
                'tagihan_id' => $t->id,
                'diunggah_oleh' => $user->id,
                'nominal' => $data['nominal'],
                'tgl_transfer' => $data['tgl_transfer'],
                'bukti_path' => $bukti->store("tagihan/{$t->id}", config('pengajuan.disk')),
                'bukti_nama' => $bukti->getClientOriginalName(),
            ])->refresh();

            $t->forceFill(['status' => StatusTagihan::MenungguVerifikasi])->save();

            Auditor::catat('pembayaran.unggah', $bayar, null, ['status' => $bayar->status->value]);
            Notifier::kirim(Notifier::peran('admin'), "Bukti pembayaran {$t->nomor} perlu diverifikasi", null, 'pembayaran', $bayar->id);

            return $bayar;
        });
    }

    public function verifikasi(Pembayaran $pembayaran, User $admin, bool $valid, ?string $catatan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $admin, $valid, $catatan) {
            $b = Pembayaran::query()->lockForUpdate()->findOrFail($pembayaran->id);

            if ($b->status !== StatusPembayaran::MenungguVerifikasi) {
                throw new AlurException('Bukti pembayaran ini sudah diverifikasi.');
            }

            $b->forceFill([
                'status' => $valid ? StatusPembayaran::Valid : StatusPembayaran::Ditolak,
                'catatan' => $catatan,
                'diverifikasi_oleh' => $admin->id,
                'diverifikasi_at' => now(),
            ])->save();

            // Ditolak → tagihan kembali "belum dibayar" agar instansi bisa unggah ulang.
            $b->tagihan->forceFill([
                'status' => $valid ? StatusTagihan::Valid : StatusTagihan::BelumDibayar,
            ])->save();

            Auditor::catat('pembayaran.verifikasi', $b, ['status' => 'menunggu_verifikasi'], ['status' => $b->status->value]);
            Notifier::kirim(
                Notifier::user($b->tagihan->pengajuan->dibuat_oleh),
                'Bukti pembayaran '.($valid ? 'dinyatakan valid' : 'ditolak'),
                $catatan,
                'pembayaran',
                $b->id
            );

            return $b;
        });
    }

    public function rekonsiliasi(Pembayaran $pembayaran, User $keuangan, ?string $catatan): Pembayaran
    {
        return DB::transaction(function () use ($pembayaran, $keuangan, $catatan) {
            $b = Pembayaran::query()->lockForUpdate()->findOrFail($pembayaran->id);

            if ($b->status !== StatusPembayaran::Valid) {
                throw new AlurException('Rekonsiliasi hanya untuk pembayaran yang sudah dinyatakan valid oleh Admin.');
            }
            if ($b->direkonsiliasi_at !== null) {
                throw new AlurException('Pembayaran ini sudah direkonsiliasi.');
            }

            $b->forceFill([
                'direkonsiliasi_oleh' => $keuangan->id,
                'direkonsiliasi_at' => now(),
                'catatan_rekonsiliasi' => $catatan,
            ])->save();

            Auditor::catat('pembayaran.rekonsiliasi', $b, null, ['direkonsiliasi_at' => $b->direkonsiliasi_at->toIso8601String()]);

            return $b;
        });
    }
}
