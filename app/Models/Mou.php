<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** STUB modul Instansi & MoU. */
class Mou extends Model
{
    protected $table = 'mou';
    protected $fillable = ['instansi_id', 'nomor', 'tgl_mulai', 'tgl_berakhir', 'file_path'];
    protected $casts = ['tgl_mulai' => 'date', 'tgl_berakhir' => 'date'];
}
