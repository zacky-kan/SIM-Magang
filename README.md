# SIM-Magang (Sistem Informasi Manajemen Magang Rumah Sakit)

Repositori resmi untuk pengembangan **SIM-Magang** berbasis **Laravel / PHP**.

## Standar Pengembangan & Tata Kelola Repositori

Sebelum mulai berkontribusi atau menulis kode, seluruh pengembang wajib mengikuti panduan yang telah ditetapkan pada dokumen berikut:

- **Panduan Kontribusi, Branching, Commit & Standar Kode**: [CONTRIBUTING.md](./CONTRIBUTING.md)
- **Aturan Formatting PHP (Laravel Pint)**: [pint.json](./pint.json)
- **Konsistensi Editor**: [.editorconfig](./.editorconfig)

## Ringkasan Alur Kerja (GitHub Flow)

1. Pastikan branch `main` lokal selalu terbaru:
   ```bash
   git checkout main
   git pull origin main
   ```
2. Buat branch baru sesuai jenis pekerjaan (`feature/*`, `fix/*`, `chore/*`, `docs/*`):
   ```bash
   git checkout -b feature/nama-fitur
   ```
3. Gunakan format pesan commit **Conventional Commits** (contoh: `feat(absensi): tambah validasi jam masuk`).
4. Pastikan format kode sesuai standar sebelum push:
   ```bash
   ./vendor/bin/pint --test
   php artisan test
   ```
5. Push branch ke GitHub dan buat **Pull Request** ke `main` untuk direview.

## Menghubungkan ke Remote GitHub (Setup Awal Admin)

Jika repositori remote di GitHub baru dibuat, hubungkan repositori lokal ini dengan perintah:

```bash
git remote add origin <URL_REPO_GITHUB>
git push -u origin main
```

Pastikan **Branch Protection Rule** pada branch `main` diaktifkan di pengaturan repositori GitHub (lihat bagian akhir [CONTRIBUTING.md](./CONTRIBUTING.md)).
