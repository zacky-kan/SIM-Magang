# SIM-Magang (Sistem Informasi Manajemen Magang Rumah Sakit)

Repositori resmi untuk pengembangan **SIM-Magang** menggunakan **Laravel 12 + Inertia.js + Vue 3 + Tailwind CSS**.

## Stack Teknologi

- **Backend**: PHP 8.2+ & Laravel 12
- **Frontend**: Vue 3 + Inertia.js 2 + Tailwind CSS + Vite
- **Autentikasi**: Scaffolding Login, Register, Reset Password, Verifikasi Email, dan Pengaturan Profil bawaan
- **Database**: SQLite (default lokal), siap untuk PostgreSQL / MySQL (lihat [.env.example](./.env.example))
- **Kualitas Kode**: Laravel Pint ([pint.json](./pint.json)), ESLint ([eslint.config.js](./eslint.config.js)), Prettier ([.prettierrc](./.prettierrc))

## Setup Lokal

1. Salin environment file (jika belum ada) dan pasang dependensi:
   ```bash
   cp .env.example .env
   composer install
   npm install
   ```
2. Siapkan kunci aplikasi, database SQLite, dan migrasi:
   ```bash
   php artisan key:generate
   touch database/database.sqlite
   php artisan migrate
   ```
   *(Untuk menggunakan **PostgreSQL** atau **MySQL**, ubah konfigurasi `DB_*` di `.env` mengikuti contoh pada [.env.example](./.env.example).)*
3. Jalankan server pengembangan (Laravel + Queue + Pail + Vite):
   ```bash
   composer run dev
   ```
   Atau bangun aset produksi sekali jalan:
   ```bash
   npm run build
   ```

## Standar Pengembangan & Tata Kelola Repositori

Seluruh pengembang wajib mengikuti panduan berikut sebelum mengajukan Pull Request:

- **Panduan Kontribusi, Branching, Commit & Standar Kode**: [CONTRIBUTING.md](./CONTRIBUTING.md)
- **Aturan Formatting PHP (Laravel Pint)**: [pint.json](./pint.json)
- **Konsistensi Editor**: [.editorconfig](./.editorconfig)

### Ringkasan Pemeriksaan Sebelum Push

```bash
./vendor/bin/pint --test
npm run format:check
npx eslint .
npm run build
php artisan test
```

## Menghubungkan ke Remote GitHub (Setup Awal Admin)

```bash
git remote add origin <URL_REPO_GITHUB>
git push -u origin main
```

Pastikan **Branch Protection Rule** pada branch `main` diaktifkan di pengaturan repositori GitHub (lihat bagian akhir [CONTRIBUTING.md](./CONTRIBUTING.md)).
