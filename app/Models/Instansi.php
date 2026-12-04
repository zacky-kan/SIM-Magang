<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** STUB modul Instansi & MoU. */
class Instansi extends Model
{
    protected $table = 'instansi';
    protected $fillable = ['nama', 'jenis', 'alamat', 'email', 'no_telp'];

    public function mou(): HasMany
    {
        return $this->hasMany(Mou::class, 'instansi_id');
    }

    /** MoU yang masih berlaku hari ini. */
    public function punyaMouAktif(): bool
    {
        return $this->mou()
            ->whereDate('tgl_mulai', '<=', today())
            ->whereDate('tgl_berakhir', '>=', today())
            ->exists();
    }
}
