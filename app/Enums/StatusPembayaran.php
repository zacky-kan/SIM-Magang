<?php

namespace App\Enums;

enum StatusPembayaran: string
{
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Valid = 'valid';
    case Ditolak = 'ditolak';
}
