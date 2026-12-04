<?php

return [
    /*
     | Peran sistem (proposal: lima peran + Bagian Keuangan untuk rekonsiliasi pembayaran).
     | 'mfa' => true  : wajib autentikasi multi-faktor saat login (NFR Keamanan: Admin & Super Admin).
     */
    'peran' => [
        'super_admin' => ['label' => 'Super Admin',     'mfa' => true],
        'admin'       => ['label' => 'Admin',           'mfa' => true],
        'keuangan'    => ['label' => 'Bagian Keuangan', 'mfa' => false],
        'instansi'    => ['label' => 'Instansi Pendidikan/Non-IP', 'mfa' => false],
        'preseptor'   => ['label' => 'Preseptor',       'mfa' => false],
        'mahasiswa'   => ['label' => 'Mahasiswa',       'mfa' => false],
    ],

    /*
     | Siapa boleh membuat/mengelola akun peran apa (KF-02 + tabel aktor 3.5.1 & 3.5.2).
     | Akun Super Admin sengaja TIDAK bisa dibuat lewat API: gunakan `php artisan akun:buat-super-admin`.
     */
    'dapat_dibuat_oleh' => [
        'super_admin' => ['admin', 'keuangan', 'instansi', 'preseptor', 'mahasiswa'],
        'admin'       => ['instansi', 'preseptor', 'mahasiswa'],
    ],

    // Pembatasan percobaan login (per kombinasi email + IP)
    'login' => [
        'maks_percobaan' => 5,
        'tunggu_detik'   => 900,
    ],

    // MFA via kode OTP 6 digit yang dikirim ke email resmi
    'mfa' => [
        'berlaku_menit'         => 5,
        'maks_percobaan'        => 5,
        'jeda_kirim_ulang_detik' => 60,
        'maks_kirim_ulang'      => 3,
    ],

    // Batas durasi sesi (NFR Keamanan)
    'sesi' => [
        'maks_menit' => 480,  // umur mutlak token (8 jam)
        'idle_menit' => 30,   // logout otomatis bila tidak ada aktivitas
    ],

    // Tautan aktivasi: sekali pakai & berbatas waktu
    'aktivasi' => [
        'berlaku_jam' => 48,
    ],

    'password' => [
        'min'        => 10,
        'cek_bocor'  => env('PASSWORD_CEK_BOCOR', false), // true = cek ke haveibeenpwned (butuh internet)
    ],

    // Alamat frontend: tujuan tautan di email (aktivasi & reset kata sandi)
    'frontend_url' => env('FRONTEND_URL', 'http://localhost:3000'),

    /*
     | Menu per peran (KF-01: pembatasan menu berdasarkan peran). Dikirim di /auth/me dan respons login.
     | Ini HANYA petunjuk tampilan untuk frontend; keamanan sebenarnya tetap di middleware/policy backend.
     | Sesuaikan 'key' dengan routing frontend.
     */
    'menu' => [
        'super_admin' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'persetujuan', 'label' => 'Persetujuan'],
            ['key' => 'instansi', 'label' => 'Instansi & MoU'],
            ['key' => 'pengguna', 'label' => 'Pengguna'],
            ['key' => 'laporan', 'label' => 'Laporan & Monitoring'],
            ['key' => 'audit-log', 'label' => 'Audit Log'],
        ],
        'admin' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'pengajuan', 'label' => 'Pengajuan'],
            ['key' => 'instansi', 'label' => 'Instansi & MoU'],
            ['key' => 'peserta', 'label' => 'Peserta'],
            ['key' => 'penempatan', 'label' => 'Penempatan & Jadwal'],
            ['key' => 'pembayaran', 'label' => 'Pembayaran'],
            ['key' => 'sertifikat', 'label' => 'Sertifikat'],
            ['key' => 'pengguna', 'label' => 'Pengguna'],
            ['key' => 'evaluasi', 'label' => 'Evaluasi'],
            ['key' => 'laporan-insiden', 'label' => 'Laporan Insiden'],
            ['key' => 'laporan', 'label' => 'Laporan'],
        ],
        'keuangan' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'pembayaran', 'label' => 'Rekonsiliasi Pembayaran'],
        ],
        'instansi' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'pengajuan', 'label' => 'Pengajuan'],
            ['key' => 'peserta', 'label' => 'Peserta'],
            ['key' => 'pembayaran', 'label' => 'Pembayaran'],
            ['key' => 'sertifikat', 'label' => 'Sertifikat'],
            ['key' => 'evaluasi', 'label' => 'Evaluasi'],
        ],
        'preseptor' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'bimbingan', 'label' => 'Peserta Bimbingan'],
            ['key' => 'logbook', 'label' => 'Review Logbook'],
            ['key' => 'penilaian', 'label' => 'Penilaian'],
            ['key' => 'tugas', 'label' => 'Tugas'],
            ['key' => 'evaluasi', 'label' => 'Evaluasi'],
        ],
        'mahasiswa' => [
            ['key' => 'dasbor', 'label' => 'Dasbor'],
            ['key' => 'jadwal', 'label' => 'Jadwal'],
            ['key' => 'absensi', 'label' => 'Absensi'],
            ['key' => 'logbook', 'label' => 'Logbook'],
            ['key' => 'tugas', 'label' => 'Tugas'],
            ['key' => 'laporan-akhir', 'label' => 'Laporan Akhir'],
            ['key' => 'evaluasi', 'label' => 'Evaluasi'],
            ['key' => 'sertifikat', 'label' => 'Sertifikat'],
            ['key' => 'laporan-insiden', 'label' => 'Lapor Insiden'],
        ],
    ],
];
