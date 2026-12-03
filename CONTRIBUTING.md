# Panduan Kontribusi & Standar Pengembangan SIM-Magang RS

Dokumen ini menjadi acuan resmi seluruh tim pengembang (internal IT RS maupun peserta magang/kontributor) dalam mengelola kode di repositori **SIM-Magang**.

---

## 1. Aturan Branching (GitHub Flow)

Repositori ini menerapkan **GitHub Flow** yang sederhana dan berfokus pada kestabilan branch utama.

### Branch Utama
- **`main`**: Satu-satunya branch jangka panjang. Kode di `main` harus selalu stabil, bersih, teruji, dan siap untuk deployment.
- **Dilarang melakukan commit atau force-push langsung ke `main`.** Semua perubahan wajib masuk melalui **Pull Request (PR)**.

### Aturan Penamaan Branch Kerja
Setiap pekerjaan baru wajib dibuat dari branch `main` terbaru dengan format:

```text
<prefix>/<deskripsi-singkat>
```

atau jika menggunakan nomor tiket/issue:

```text
<prefix>/<kode-issue>-<deskripsi-singkat>
```

| Prefix | Kegunaan | Contoh |
| :--- | :--- | :--- |
| `feature/` | Penambahan fitur atau modul baru | `feature/pendaftaran-peserta`, `feature/SIM-12-cetak-sertifikat` |
| `fix/` | Perbaikan bug atau error | `fix/validasi-nik-ganda`, `fix/SIM-34-session-timeout` |
| `hotfix/` | Perbaikan darurat untuk bug kritis di produksi | `hotfix/error-login-admin` |
| `refactor/` | Perbaikan struktur kode tanpa mengubah perilaku | `refactor/service-penempatan-unit` |
| `docs/` | Penambahan atau pembaruan dokumentasi | `docs/panduan-instalasi` |
| `chore/` | Pembaruan konfigurasi, dependensi, atau build | `chore/update-laravel-pint` |

**Ketentuan penamaan branch:**
- Gunakan huruf kecil semua (`lowercase`) dan pemisah tanda hubung (`kebab-case`).
- Jangan menggunakan spasi, garis bawah (`_`), atau karakter khusus.
- Buat branch berumur pendek dan fokus pada satu tujuan agar mudah direview.
- Hapus branch setelah Pull Request selesai di-merge ke `main`.

---

## 2. Konvensi Commit (Conventional Commits)

Semua pesan commit wajib mengikuti spesifikasi **[Conventional Commits](https://www.conventionalcommits.org/)** agar riwayat perubahan mudah dibaca dan dilacak.

### Format
```text
<type>(<scope>): <deskripsi singkat>
```
*(Bagian `(<scope>)` bersifat opsional, namun sangat disarankan untuk menyebut nama modul/area seperti `auth`, `peserta`, `absensi`, `logbook`, `unit`, `api`.)*

### Daftar Tipe Commit
- `feat`: Menambahkan fitur baru
- `fix`: Memperbaiki bug
- `docs`: Perubahan dokumentasi saja
- `style`: Perubahan format/spasi/titik koma tanpa mengubah logika kode
- `refactor`: Perubahan struktur kode (bukan fitur baru maupun perbaikan bug)
- `perf`: Peningkatan performa
- `test`: Menambah atau memperbaiki unit/feature test
- `chore`: Pembaruan dependensi, konfigurasi tooling, atau hal non-aplikasi
- `ci`: Perubahan pada workflow CI/CD

### Aturan Penulisan Pesan Commit
1. Gunakan kalimat imperatif (kata kerja dasar), misal: `tambah`, `perbaiki`, `hapus`, `ubah` (atau `add`, `fix`, `remove`, `update` — konsisten per commit).
2. Awali deskripsi dengan huruf kecil dan **jangan** diakhiri tanda titik.
3. Jaga baris subjek maksimal 72 karakter.
4. Jika ada perubahan yang merusak kompatibilitas (*breaking change*), tambahkan `!` setelah tipe/scope (contoh: `feat(api)!: ubah format respons jadwal`).

**Contoh Baik:**
```text
feat(pendaftaran): tambah validasi berkas surat pengantar kampus
fix(absensi): perbaiki perhitungan keterlambatan shift pagi
refactor(logbook): pindahkan logika approval ke LogbookService
docs: perbarui panduan setup environment lokal
```

**Contoh yang Dihindari:**
```text
update code
fix bug lagi
WIP
Perubahan pada halaman login.
```

---

## 3. Standar Kode (Laravel / PHP)

### Gaya Penulisan & Linting
- Mengikuti standar **PSR-12** dan preset **Laravel** melalui **Laravel Pint** (konfigurasi tersedia di [pint.json](./pint.json)).
- Konfigurasi editor mengacu pada [.editorconfig](./.editorconfig) (indentasi 4 spasi untuk PHP, 2 spasi untuk YAML/JSON/JS/CSS, line ending `LF`, UTF-8).
- Jalankan pemeriksaan format sebelum membuat commit atau PR:
  ```bash
  ./vendor/bin/pint --test
  ```
  Untuk merapikan format secara otomatis:
  ```bash
  ./vendor/bin/pint
  ```

### Konvensi Penamaan & Struktur Laravel
| Komponen | Konvensi | Contoh |
| :--- | :--- | :--- |
| **Controller** | `PascalCase`, singular + `Controller` | `InternController`, `LogbookController` |
| **Model** | `PascalCase`, singular | `Intern`, `PlacementUnit`, `Attendance` |
| **Migration** | Timestamp Laravel + deskripsi `snake_case` | `2026_12_03_000001_create_interns_table.php` |
| **Tabel & Kolom DB** | `snake_case` (tabel jamak, kolom tunggal) | Tabel `interns`, kolom `full_name`, `unit_id` |
| **Form Request** | `PascalCase` + `Request` | `StoreInternRequest`, `UpdateAttendanceRequest` |
| **Service / Action** | `PascalCase` + `Service` / `Action` | `AttendanceService`, `ApproveLogbookAction` |
| **Blade View** | `kebab-case.blade.php` | `resources/views/interns/create-profile.blade.php` |
| **Route URL** | `kebab-case`, jamak untuk resource | `/interns`, `/placement-units` |
| **Route Name** | `dot.notation` | `interns.index`, `interns.store` |
| **Method & Variabel** | `camelCase` | `getActiveInterns()`, `$placementUnit` |
| **Konstanta** | `UPPER_SNAKE_CASE` | `MAX_ABSENCE_DAYS` |

### Praktik Arsitektur & Kualitas Kode
- **Thin Controller**: Pisahkan validasi input ke kelas `FormRequest` dan logika bisnis yang kompleks ke `app/Services/` atau `app/Actions/`.
- **Type Hints**: Selalu sertakan tipe parameter dan tipe kembalian (*return type*) pada setiap method baru.
- **Hindari N+1 Query**: Gunakan eager loading (`with(...)`) saat mengambil relasi Eloquent.
- **Hindari Kode Duplikat**: Ekstrak logika yang berulang ke helper, trait, atau service.

### Standar Kode Frontend (Inertia.js + Vue 3 + Tailwind CSS)
- Gunakan `<script setup lang="ts">` pada komponen Vue 3 (`resources/js/pages/`, `resources/js/components/`, `resources/js/layouts/`).
- Penamaan file komponen dan halaman Vue menggunakan `PascalCase.vue` (misal `Dashboard.vue`, `AppSidebar.vue`), sedangkan composable menggunakan `camelCase` dengan prefix `use` (misal `useAppearance.ts`).
- Gunakan styling berbasis **Tailwind CSS** dan komponen UI bersama yang sudah tersedia di `resources/js/components/`.
- Jalankan pemeriksaan format & lint frontend sebelum commit/PR:
  ```bash
  npm run format:check
  npx eslint .
  ```
  Untuk merapikan otomatis: `npm run format` dan `npm run lint`.

### Keamanan & Kerahasiaan Data Rumah Sakit
- **Dilarang keras** meng-commit file `.env`, kredensial database, API key, token, sertifikat, atau private key. Pastikan `.env.example` hanya berisi nama variabel tanpa nilai sensitif.
- **Dilarang keras** memasukkan data nyata pasien, pegawai, maupun peserta magang (NIK, nomor rekam medis, nomor telepon, alamat asli, dokumen identitas) ke dalam kode, migration, seeder, atau file test. Selalu gunakan data dummy/Faker.
- Gunakan Query Builder / Eloquent ORM dengan parameter binding. Hindari raw SQL yang menggabungkan input pengguna secara langsung.
- Selalu terapkan authorization check (`Policy` / `Gate` / middleware role) pada setiap endpoint yang mengakses data internal RS.

---

## 4. Alur Pull Request & Code Review

### Langkah Kerja Pengembang
1. Sinkronkan branch `main`:
   ```bash
   git checkout main
   git pull origin main
   ```
2. Buat branch kerja baru sesuai aturan penamaan:
   ```bash
   git checkout -b feature/nama-fitur
   ```
3. Kerjakan perubahan dengan commit-commit kecil yang jelas (Conventional Commits).
4. Jalankan pengecekan lokal sebelum push:
   ```bash
   ./vendor/bin/pint --test
   npm run format:check
   npx eslint .
   npm run build
   php artisan test
   ```
5. Push branch ke GitHub dan buka Pull Request menuju `main`:
   ```bash
   git push -u origin feature/nama-fitur
   ```

### Checklist Sebelum Mengajukan PR
- [ ] Kode PHP sudah sesuai standar PSR-12 / lulus `./vendor/bin/pint --test`.
- [ ] Kode Vue/TS sudah rapi dan bebas error lint (`npm run format:check` & `npx eslint .`).
- [ ] Build Vite (`npm run build`) dan seluruh test (`php artisan test`) lulus.
- [ ] Tidak ada file sensitif (`.env`, key, data nyata RS) atau file debugging (`dd()`, `dump()`, `console.log`).
- [ ] Perubahan UI disertai tangkapan layar (*screenshot*) pada deskripsi PR.
- [ ] Pesan commit mengikuti format Conventional Commits.

### Rekomendasi Pengaturan Proteksi Branch di GitHub
Admin repositori disarankan mengaktifkan **Branch Protection Rules** pada branch `main` di **Settings → Branches**:
1. **Require a pull request before merging** (minimal **1 approval** dari reviewer/lead).
2. **Dismiss stale pull request approvals when new commits are pushed**.
3. **Require status checks to pass before merging** (jika CI workflow sudah aktif).
4. **Do not allow bypassing the above settings** (opsional sesuai kebijakan tim).
5. Nonaktifkan **Allow force pushes** dan **Allow deletions**.
