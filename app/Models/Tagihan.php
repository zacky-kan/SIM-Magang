<?php

namespace App\Models;

use App\Enums\StatusTagihan;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tagihan extends Model
{
    protected $table = 'tagihan';

    protected $fillable = ['pengajuan_id', 'nominal', 'jatuh_tempo', 'rekening_tujuan', 'keterangan', 'diterbitkan_oleh'];

    protected $casts = [
        'status' => StatusTagihan::class,
        'nominal' => 'decimal:2',
        'jatuh_tempo' => 'date',
    ];

    protected static function booted(): void
    {
        static::created(function (Tagihan $t) {
            $t->forceFill([
                'nomor' => sprintf('%s/%s/%05d', config('pengajuan.prefix_nomor.tagihan'), now()->year, $t->id),
            ])->saveQuietly();
        });
    }

    public function pengajuan(): BelongsTo
    {
        return $this->belongsTo(Pengajuan::class, 'pengajuan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }
}
