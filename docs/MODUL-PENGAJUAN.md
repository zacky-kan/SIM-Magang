# Modul Pengajuan Magang/Praktik/Pelatihan

Implementasi backend untuk modul **Pengajuan** pada proposal *Sistem Magang dan Penelitian RSUD dr. Wahidin Sudiro Husodo*
(KF-04, KF-06, KF-07, KF-21 + riwayat versi, audit log, dan notifikasi KF-15 yang menempel pada alur ini).

**Cakupan: 35 endpoint** — pengajuan, dokumen, peserta, adendum, tagihan, pembayaran.
Penelitian, penjadwalan, logbook, sertifikat, dan lainnya **tidak** termasuk (modul terpisah).

> Status pengujian: seluruh file lolos `php -l` (PHP 8.3). Test di `tests/Feature` **belum dijalankan** karena
> membutuhkan proyek Laravel + paket terpasang. Jalankan dulu sebelum dipakai: `php artisan test --filter=PengajuanAlurTest`.

> Instalasi & konfigurasi: lihat **README.md** di root paket (satu proyek bersama modul Auth).

## Alur status pengajuan
```
draft ──submit──▶ diajukan ──verifikasi: lengkap──▶ menunggu_persetujuan ──keputusan──▶ disetujui | ditolak
                     │                                                                      │
                     └──verifikasi: perlu_revisi──▶ perlu_revisi ──revisi (versi+1)──▶ diajukan     └─▶ adendum, tagihan
```
Adendum memakai alur yang sama (diajukan → perlu_revisi/menunggu_persetujuan → disetujui/ditolak).
Pembayaran: `tagihan(belum_dibayar) → bukti(menunggu_verifikasi) → valid | ditolak(kembali belum_dibayar) → rekonsiliasi`.

## Endpoint (`/api/v1`)

| Method | Path | Siapa | Fungsi |
|---|---|---|---|
| GET | `/pengajuan` | semua peran terkait | Daftar (filter: `status, jenis, instansi_id, q, dari, sampai, per_page`); instansi hanya melihat miliknya |
| POST | `/pengajuan` | instansi | Buat draft |
| GET | `/pengajuan/{id}` | staf / instansi pemilik | Detail + dokumen aktif + peserta + tagihan |
| PUT | `/pengajuan/{id}` | instansi pemilik | Ubah (hanya draft/perlu_revisi) |
| DELETE | `/pengajuan/{id}` | instansi pemilik | Hapus (hanya draft) |
| POST | `/pengajuan/{id}/submit` | instansi pemilik | draft → diajukan (cek dokumen wajib, ≥1 peserta, MoU aktif) |
| POST | `/pengajuan/{id}/revisi` | instansi pemilik | perlu_revisi → diajukan (versi + 1) |
| POST | `/pengajuan/{id}/verifikasi` | admin | `hasil`: `lengkap` \| `perlu_revisi` (+`catatan`, `batas_revisi`) |
| POST | `/pengajuan/{id}/keputusan` | super_admin | `keputusan`: `setuju` \| `tolak` (+`alasan`) |
| GET | `/pengajuan/{id}/riwayat` | staf / pemilik | Riwayat status & snapshot versi |
| GET | `/pengajuan/{id}/dokumen` | staf / pemilik | Dokumen aktif |
| POST | `/pengajuan/{id}/dokumen` | instansi pemilik | Unggah (`jenis`, `file`); jenis sama menggantikan yang aktif |
| DELETE | `/pengajuan/{id}/dokumen/{dokumen}` | instansi pemilik | Nonaktifkan (berkas tetap untuk jejak audit) |
| GET | `/pengajuan/{id}/dokumen/{dokumen}/download` | staf / pemilik | Unduh (lewat cek hak akses) |
| GET | `/pengajuan/{id}/peserta` | staf / pemilik | Daftar peserta + status verifikasi |
| POST | `/pengajuan/{id}/peserta` | instansi pemilik | Tambah satu peserta |
| POST | `/pengajuan/{id}/peserta/import` | instansi pemilik | Tambah banyak (`peserta: [...]`, maks 200) |
| PUT | `/pengajuan/{id}/peserta/{peserta}` | instansi pemilik | Ubah data peserta |
| DELETE | `/pengajuan/{id}/peserta/{peserta}` | instansi pemilik | Lepas dari pengajuan |
| POST | `/pengajuan/{id}/peserta/{peserta}/verifikasi` | admin | `hasil`: `terverifikasi` \| `ditolak` |
| GET | `/pengajuan/{id}/adendum` | staf / pemilik | Daftar adendum |
| POST | `/pengajuan/{id}/adendum` | instansi pemilik | Ajukan (`jenis_perubahan`: `tambah_peserta` \| `ubah_waktu` \| `lainnya`, `surat`) |
| GET | `/adendum/{id}` | staf / pemilik | Detail |
| POST | `/adendum/{id}/revisi` | instansi pemilik | Perbaiki setelah "Perlu Revisi" |
| POST | `/adendum/{id}/verifikasi` | admin | Sama seperti verifikasi pengajuan |
| POST | `/adendum/{id}/keputusan` | super_admin | Setuju → perubahan **otomatis diterapkan**, versi naik |
| GET | `/adendum/{id}/surat` | staf / pemilik | Unduh surat permohonan |
| GET | `/pengajuan/{id}/tagihan` | staf / pemilik | Tagihan + riwayat pembayaran |
| POST | `/pengajuan/{id}/tagihan` | admin | Terbitkan tagihan (pengajuan harus disetujui) |
| POST | `/tagihan/{id}/bukti-bayar` | instansi pemilik | Unggah bukti (`nominal`, `tgl_transfer`, `bukti`) |
| GET | `/pembayaran` | admin, keuangan | Daftar (`status`, `belum_rekonsiliasi=1`) |
| GET | `/pembayaran/{id}` | staf / pemilik | Detail |
| GET | `/pembayaran/{id}/bukti` | staf / pemilik | Unduh bukti |
| POST | `/pembayaran/{id}/verifikasi` | admin | `hasil`: `valid` \| `ditolak` |
| POST | `/pembayaran/{id}/rekonsiliasi` | keuangan | Konfirmasi dana masuk |

Kode respons: `201` dibuat · `403` bukan hak Anda · `404` tidak ada / bukan bagian dari induknya ·
`409` aksi tidak valid untuk status saat ini · `422` validasi gagal.

### Contoh
```bash
# Buat draft
curl -X POST /api/v1/pengajuan -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -d '{"jenis":"magang","judul":"Magang Keperawatan","tgl_mulai":"2027-02-01","tgl_selesai":"2027-03-15"}'

# Unggah dokumen (multipart)
curl -X POST /api/v1/pengajuan/1/dokumen -H "Authorization: Bearer $TOKEN" -H "Accept: application/json" \
  -F jenis=proposal -F file=@proposal.pdf

# Admin: minta revisi
curl -X POST /api/v1/pengajuan/1/verifikasi -H "Authorization: Bearer $ADMIN" -H "Accept: application/json" \
  -d '{"hasil":"perlu_revisi","catatan":"Surat belum ditandatangani","batas_revisi":"2027-01-10"}'
```

## Keputusan desain & asumsi (cek ke tim / mentor)
- **Status tidak bisa diubah lewat mass-assignment.** Semua transisi lewat `PengajuanWorkflow` / `AdendumWorkflow`
  dalam transaksi + `lockForUpdate()`, sehingga dua klik bersamaan tidak menghasilkan status ganda.
- **Policy = "siapa", Workflow = "status-nya boleh?"**. Instansi hanya mengakses data instansinya sendiri.
- **Syarat submit** (`PengajuanWorkflow::validasiKelengkapan`): 4 dokumen wajib (surat, proposal, bukti MoU, akreditasi — KF-04),
  ≥1 peserta, dan MoU instansi masih berlaku. Ubah di `JenisDokumen::wajib()` bila kebijakan RS berbeda.
- **Syarat waktu adendum** tidak dirinci di proposal → dibuat konfigurabel: `config/pengajuan.php → adendum_batas_hari`
  (default 0 = boleh sampai hari mulai). Hanya satu adendum aktif per pengajuan.
- **Satu tagihan per pengajuan.** Jika tagihan perlu direvisi (mis. setelah adendum tambah peserta), perlu aturan tambahan.
- **Penjadwalan tak menunggu rekonsiliasi**: cukup `pembayaran_valid = true` (field di `PengajuanResource`), sesuai alur butir 8 proposal.
- **Super Admin bertindak atas nama Direktur** (delegasi); pelaku dan waktu tercatat di `pengajuan_riwayat` dan `audit_log`.
- **Berkas disimpan di disk privat** dan hanya bisa diunduh lewat endpoint ber-otorisasi. Dokumen lama tidak dihapus (`aktif=false`).

## Belum dicakup (TODO)
- Pendaftaran akun instansi, aktivasi tautan sekali pakai, MFA Admin/Super Admin (modul auth).
- **Pemindaian virus** berkas unggahan (NFR keamanan) — validasi jenis/ukuran sudah ada; tambahkan ClamAV bila diperlukan.
- Pengingat terjadwal (batas revisi, rekonsiliasi ≤ 1 bulan) → `php artisan make:command` + Laravel Scheduler.
- Notifikasi email (saat ini hanya channel `database`; tambahkan `mail` di `NotifikasiSistem::via()`).
- Penempatan/jadwal, serah terima, orientasi, dll. yang berjalan setelah pengajuan disetujui.
