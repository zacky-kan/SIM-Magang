<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Peserta extends Model
{
    protected $table = 'peserta';
    protected $fillable = ['instansi_id', 'user_id', 'nama', 'nim', 'prodi', 'email', 'no_hp'];
}
