<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor')->nullable()->unique();
            $t->foreignId('instansi_id')->constrained('instansi');
            $t->foreignId('dibuat_oleh')->constrained('users');
            $t->string('jenis');                       // magang | praktik | pelatihan
            $t->string('judul');
            $t->date('tgl_mulai');
            $t->date('tgl_selesai');
            $t->string('status')->default('draft');
            $t->unsignedInteger('versi')->default(1);
            $t->text('catatan_revisi')->nullable();
            $t->date('batas_revisi')->nullable();
            $t->text('alasan_penolakan')->nullable();
            $t->timestamp('diajukan_at')->nullable();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $t->timestamp('diverifikasi_at')->nullable();
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $t->timestamp('diputuskan_at')->nullable();
            $t->timestamps();
            $t->softDeletes();

            $t->index(['instansi_id', 'status']);
            $t->index('status');
        });

        Schema::create('pengajuan_dokumen', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $t->string('jenis');
            $t->string('nama_asli');
            $t->string('path');
            $t->string('mime')->nullable();
            $t->unsignedBigInteger('ukuran')->default(0);
            $t->unsignedInteger('versi')->default(1);   // versi pengajuan saat diunggah
            $t->boolean('aktif')->default(true);        // dokumen lama tetap disimpan sebagai riwayat
            $t->foreignId('diunggah_oleh')->constrained('users');
            $t->timestamps();

            $t->index(['pengajuan_id', 'aktif']);
        });

        Schema::create('peserta', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instansi_id')->constrained('instansi');
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('nama');
            $t->string('nim');
            $t->string('prodi')->nullable();
            $t->string('email')->nullable();
            $t->string('no_hp')->nullable();
            $t->timestamps();

            $t->unique(['instansi_id', 'nim']);
        });

        Schema::create('pengajuan_peserta', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $t->foreignId('peserta_id')->constrained('peserta')->cascadeOnDelete();
            $t->string('status')->default('terdaftar'); // terdaftar | terverifikasi | ditolak
            $t->text('catatan')->nullable();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $t->timestamps();

            $t->unique(['pengajuan_id', 'peserta_id']);
        });

        // Riwayat status + snapshot versi (KF-21: "sistem menyimpan riwayat versi")
        Schema::create('pengajuan_riwayat', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $t->unsignedInteger('versi');
            $t->string('aksi');
            $t->string('dari_status')->nullable();
            $t->string('ke_status')->nullable();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('catatan')->nullable();
            $t->json('snapshot')->nullable();
            $t->timestamps();

            $t->index('pengajuan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_riwayat');
        Schema::dropIfExists('pengajuan_peserta');
        Schema::dropIfExists('peserta');
        Schema::dropIfExists('pengajuan_dokumen');
        Schema::dropIfExists('pengajuan');
    }
};
