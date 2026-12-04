<?php

namespace App\Enums;

enum AkunStatus: string
{
    case MenungguAktivasi = 'menunggu_aktivasi';
    case Aktif = 'aktif';
    case Nonaktif = 'nonaktif';

    public function label(): string
    {
        return match ($this) {
            self::MenungguAktivasi => 'Menunggu Aktivasi',
            self::Aktif => 'Aktif',
            self::Nonaktif => 'Nonaktif',
        };
    }
}
