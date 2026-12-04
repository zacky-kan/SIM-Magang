<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class PengajuanRoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['super_admin', 'admin', 'keuangan', 'instansi', 'preseptor', 'mahasiswa'] as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
