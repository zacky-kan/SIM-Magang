<?php

namespace App\Models;

use App\Enums\StatusPembayaran;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = ['tagihan_id', 'diunggah_oleh', 'nominal', 'tgl_transfer', 'bukti_path', 'bukti_nama'];

    protected $casts = [
        'status' => StatusPembayaran::class,
        'nominal' => 'decimal:2',
        'tgl_transfer' => 'date',
        'diverifikasi_at' => 'datetime',
        'direkonsiliasi_at' => 'datetime',
    ];

    public function tagihan(): BelongsTo
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }
}
