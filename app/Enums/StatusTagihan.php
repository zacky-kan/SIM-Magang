<?php

namespace App\Enums;

enum StatusTagihan: string
{
    case BelumDibayar = 'belum_dibayar';
    case MenungguVerifikasi = 'menunggu_verifikasi';
    case Valid = 'valid';
}
