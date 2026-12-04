<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengajuanRiwayat extends Model
{
    protected $table = 'pengajuan_riwayat';

    protected $fillable = [
        'pengajuan_id', 'versi', 'aksi', 'dari_status', 'ke_status', 'user_id', 'catatan', 'snapshot',
    ];

    protected $casts = ['snapshot' => 'array'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function catat(Pengajuan $p, string $aksi, ?string $dari, ?string $ke, ?int $userId, ?string $catatan = null): self
    {
        return static::create([
            'pengajuan_id' => $p->id,
            'versi' => $p->versi,
            'aksi' => $aksi,
            'dari_status' => $dari,
            'ke_status' => $ke,
            'user_id' => $userId,
            'catatan' => $catatan,
            'snapshot' => $p->snapshot(),
        ]);
    }
}
