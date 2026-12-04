<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Menghubungkan user dengan instansi (koordinator / dosen pembimbing) atau profil pegawai RS (preseptor). */
class Pegawai extends Model
{
    protected $table = 'pegawai';
    protected $fillable = ['user_id', 'instansi_id', 'nip', 'jabatan'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class, 'instansi_id');
    }
}
