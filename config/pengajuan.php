<?php

return [
    // Disk penyimpanan berkas. Gunakan disk PRIVAT (bukan "public") karena berisi dokumen resmi.
    'disk' => env('PENGAJUAN_DISK', 'local'),

    // Validasi unggahan (KF/NFR keamanan: jenis & ukuran berkas dibatasi)
    'maks_ukuran_kb' => 10240,
    'mimes' => 'pdf,doc,docx,jpg,jpeg,png',

    // Syarat waktu adendum: minimal N hari sebelum tgl_mulai. 0 = boleh sampai hari mulai.
    // (Proposal hanya menyebut "syarat waktu yang ditentukan" -> sesuaikan dengan kebijakan RS.)
    'adendum_batas_hari' => 0,

    'prefix_nomor' => [
        'pengajuan' => 'PGJ',
        'tagihan' => 'TGH',
    ],
];
