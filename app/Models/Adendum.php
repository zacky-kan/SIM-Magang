<?php

namespace App\Models;

use App\Enums\JenisAdendum;
use App\Enums\PengajuanStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Adendum extends Model
{
    protected $table = 'adendum';

    protected $fillable = [
        'pengajuan_id', 'diajukan_oleh', 'jenis_perubahan', 'keterangan',
        'tgl_mulai_baru', 'tgl_selesai_baru', 'peserta_baru', 'surat_path', 'surat_nama',
    ];

    protected $casts = [
        'jenis_perubahan' => JenisAdendum::class,
        'status' => PengajuanStatus::class,
        'tgl_mulai_baru' => 'date',
        'tgl_selesai_baru' => 'date',
        'batas_revisi' => 'date',
        'peserta_baru' => 'array',
        'diverifikasi_at' => 'datetime',
        'diputuskan_at' => 'datetime',
    ];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }
}
