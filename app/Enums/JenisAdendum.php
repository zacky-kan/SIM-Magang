<?php

namespace App\Enums;

enum JenisAdendum: string
{
    case TambahPeserta = 'tambah_peserta';
    case UbahWaktu = 'ubah_waktu';
    case Lainnya = 'lainnya';
}
