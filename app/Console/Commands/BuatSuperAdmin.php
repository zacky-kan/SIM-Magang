<?php

namespace App\Console\Commands;

use App\Enums\AkunStatus;
use App\Models\User;
use App\Services\AktivasiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

/**
 * Akun Super Admin pertama (tidak bisa dibuat lewat API). Aktivasi tetap lewat tautan sekali pakai.
 *   php artisan akun:buat-super-admin direktur@rs.go.id "Nama Lengkap"
 *   php artisan akun:buat-super-admin direktur@rs.go.id "Nama Lengkap" --tautan   (cetak tautan; untuk lokal tanpa SMTP)
 */
class BuatSuperAdmin extends Command
{
    protected $signature = 'akun:buat-super-admin {email} {nama} {--tautan : Cetak tautan aktivasi alih-alih mengirim email}';

    protected $description = 'Membuat akun Super Admin dan mengirim tautan aktivasi';

    public function handle(AktivasiService $aktivasi): int
    {
        $email = mb_strtolower(trim($this->argument('email')));

        $v = Validator::make(['email' => $email], ['email' => ['required', 'email', 'unique:users,email']]);
        if ($v->fails()) {
            $this->error($v->errors()->first('email'));

            return self::FAILURE;
        }

        Role::findOrCreate('super_admin', 'web');

        $user = new User(['name' => $this->argument('nama'), 'email' => $email]);
        $user->forceFill(['status' => AkunStatus::MenungguAktivasi])->save();
        $user->assignRole('super_admin');

        if ($this->option('tautan')) {
            $token = $aktivasi->buatToken($user);
            $this->info('Akun dibuat. Buka tautan berikut untuk membuat kata sandi:');
            $this->line(rtrim(config('akses.frontend_url'), '/').'/aktivasi?token='.$token);
        } else {
            $this->info($aktivasi->kirim($user)
                ? "Akun dibuat. Tautan aktivasi dikirim ke {$email}."
                : 'Akun dibuat, tetapi email gagal terkirim. Jalankan ulang dengan --tautan atau kirim ulang dari panel.');
        }

        return self::SUCCESS;
    }
}
