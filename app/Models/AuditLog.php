<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_log';
    public $timestamps = false;

    protected $fillable = ['user_id', 'aksi', 'entitas', 'entitas_id', 'nilai_sebelum', 'nilai_sesudah', 'alamat_ip', 'created_at'];

    protected $casts = [
        'nilai_sebelum' => 'array',
        'nilai_sesudah' => 'array',
        'created_at' => 'datetime',
    ];
}
