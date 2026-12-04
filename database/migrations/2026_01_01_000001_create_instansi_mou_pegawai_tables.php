
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel Instansi, MoU, dan Pegawai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('instansi', function (Blueprint $t) {
            $t->id();
            $t->string('nama');
            $t->string('jenis')->default('pendidikan');
            $t->text('alamat')->nullable();
            $t->timestamps();
        });

        Schema::create('mou', function (Blueprint $t) {
            $t->id();
            $t->foreignId('instansi_id')
                ->constrained('instansi')
                ->cascadeOnDelete();
            $t->string('nomor');
            $t->date('tgl_mulai');
            $t->date('tgl_berakhir');
            $t->string('file_path')->nullable();
            $t->timestamps();
        });

        Schema::create('pegawai', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();
            $t->foreignId('instansi_id')
                ->nullable()
                ->constrained('instansi')
                ->nullOnDelete();
            $t->string('nip')->nullable();
            $t->string('jabatan')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pegawai');
        Schema::dropIfExists('mou');
        Schema::dropIfExists('instansi');
    }
};
