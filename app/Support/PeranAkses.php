<?php

namespace App\Support;

use App\Models\User;

class PeranAkses
{
    /** @return string[] */
    public static function semua(): array
    {
        return array_keys(config('akses.peran'));
    }

    /** Peran yang boleh DIBUAT/ditetapkan oleh $actor. */
    public static function dapatDibuatOleh(User $actor): array
    {
        $hasil = [];
        foreach ($actor->getRoleNames() as $peran) {
            $hasil = array_merge($hasil, config("akses.dapat_dibuat_oleh.$peran", []));
        }

        return array_values(array_unique($hasil));
    }

    /** $actor boleh mengelola $target bila SEMUA peran target termasuk yang boleh dikelola $actor. */
    public static function bisaMengelola(User $actor, User $target): bool
    {
        $peranTarget = $target->getRoleNames()->all();

        if ($peranTarget === []) {
            return $actor->hasRole('super_admin');
        }

        return array_diff($peranTarget, self::dapatDibuatOleh($actor)) === [];
    }

    /** Menu gabungan dari semua peran user (tanpa duplikat). */
    public static function menu(User $user): array
    {
        $menu = [];
        foreach ($user->getRoleNames() as $peran) {
            foreach (config("akses.menu.$peran", []) as $item) {
                $menu[$item['key']] ??= $item;
            }
        }

        return array_values($menu);
    }
}
