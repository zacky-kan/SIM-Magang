<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            // Akun baru dibuat TANPA kata sandi; pengguna membuatnya sendiri lewat tautan aktivasi (KF-02).
            $t->string('password')->nullable()->change();

            // Default 'aktif' agar akun lama tetap bisa login; AkunService menetapkan 'menunggu_aktivasi' untuk akun baru.
            $t->string('status')->default('aktif')->after('email')->index();
            $t->timestamp('diaktifkan_at')->nullable();
            $t->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('terakhir_login_at')->nullable();
            $t->string('terakhir_login_ip', 45)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('dibuat_oleh');
            $t->dropColumn(['status', 'diaktifkan_at', 'terakhir_login_at', 'terakhir_login_ip']);
        });
    }
};
