<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Membuat peran dari config/akses.php. Jalankan: php artisan db:seed --class=RoleSeeder */
class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(config('akses.peran')) as $nama) {
            Role::findOrCreate($nama, 'web');
        }
    }
}
