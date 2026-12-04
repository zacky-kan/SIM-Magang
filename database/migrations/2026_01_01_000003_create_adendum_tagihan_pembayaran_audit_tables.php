<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('adendum', function (Blueprint $t) {
            $t->id();
            $t->foreignId('pengajuan_id')->constrained('pengajuan')->cascadeOnDelete();
            $t->foreignId('diajukan_oleh')->constrained('users');
            $t->string('jenis_perubahan');              // tambah_peserta | ubah_waktu | lainnya
            $t->text('keterangan');
            $t->date('tgl_mulai_baru')->nullable();
            $t->date('tgl_selesai_baru')->nullable();
            $t->json('peserta_baru')->nullable();
            $t->string('surat_path');
            $t->string('surat_nama');
            $t->string('status')->default('diajukan');
            $t->text('catatan_revisi')->nullable();
            $t->date('batas_revisi')->nullable();
            $t->text('alasan_penolakan')->nullable();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $t->timestamp('diverifikasi_at')->nullable();
            $t->foreignId('diputuskan_oleh')->nullable()->constrained('users');
            $t->timestamp('diputuskan_at')->nullable();
            $t->timestamps();

            $t->index(['pengajuan_id', 'status']);
        });

        Schema::create('tagihan', function (Blueprint $t) {
            $t->id();
            $t->string('nomor')->nullable()->unique();
            $t->foreignId('pengajuan_id')->unique()->constrained('pengajuan')->cascadeOnDelete();
            $t->decimal('nominal', 15, 2);
            $t->date('jatuh_tempo')->nullable();
            $t->string('rekening_tujuan');
            $t->text('keterangan')->nullable();
            $t->string('status')->default('belum_dibayar');
            $t->foreignId('diterbitkan_oleh')->constrained('users');
            $t->timestamps();
        });

        Schema::create('pembayaran', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tagihan_id')->constrained('tagihan')->cascadeOnDelete();
            $t->foreignId('diunggah_oleh')->constrained('users');
            $t->decimal('nominal', 15, 2);
            $t->date('tgl_transfer');
            $t->string('bukti_path');
            $t->string('bukti_nama');
            $t->string('status')->default('menunggu_verifikasi');
            $t->text('catatan')->nullable();
            $t->foreignId('diverifikasi_oleh')->nullable()->constrained('users');
            $t->timestamp('diverifikasi_at')->nullable();
            $t->foreignId('direkonsiliasi_oleh')->nullable()->constrained('users');
            $t->timestamp('direkonsiliasi_at')->nullable();
            $t->text('catatan_rekonsiliasi')->nullable();
            $t->timestamps();

            $t->index(['status', 'direkonsiliasi_at']);
        });

        Schema::create('audit_log', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('aksi');
            $t->string('entitas');
            $t->unsignedBigInteger('entitas_id');
            $t->json('nilai_sebelum')->nullable();
            $t->json('nilai_sesudah')->nullable();
            $t->string('alamat_ip', 45)->nullable();
            $t->timestamp('created_at')->useCurrent();

            $t->index(['entitas', 'entitas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_log');
        Schema::dropIfExists('pembayaran');
        Schema::dropIfExists('tagihan');
        Schema::dropIfExists('adendum');
    }
};
