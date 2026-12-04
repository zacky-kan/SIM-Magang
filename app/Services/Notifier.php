<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\NotifikasiSistem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class Notifier
{
    public static function peran(string $role): Collection
    {
        return User::role($role)->get();
    }

    public static function user(int $id): Collection
    {
        return User::whereKey($id)->get();
    }

    public static function kirim(Collection $penerima, string $judul, ?string $pesan, string $tipe, int $refId): void
    {
        $penerima = $penerima->unique('id')->values();
        if ($penerima->isEmpty()) {
            return;
        }
        Notification::send($penerima, new NotifikasiSistem($judul, $pesan ?? '', $tipe, $refId));
    }
}
