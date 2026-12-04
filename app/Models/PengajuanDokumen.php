<?php

namespace App\Models;

use App\Enums\JenisDokumen;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanDokumen extends Model
{
    protected $table = 'pengajuan_dokumen';

    protected $fillable = [
        'pengajuan_id', 'jenis', 'nama_asli', 'path', 'mime', 'ukuran', 'versi', 'aktif', 'diunggah_oleh',
    ];

    protected $casts = ['jenis' => JenisDokumen::class, 'aktif' => 'boolean'];

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }
}
