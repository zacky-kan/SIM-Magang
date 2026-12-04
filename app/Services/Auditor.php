<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Auditor
{
    /** Catat ke tabel audit_log (siapa, aksi, entitas, nilai sebelum/sesudah, IP). */
    public static function catat(string $aksi, Model $entitas, ?array $sebelum = null, ?array $sesudah = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'aksi' => $aksi,
            'entitas' => $entitas->getTable(),
            'entitas_id' => $entitas->getKey(),
            'nilai_sebelum' => $sebelum,
            'nilai_sesudah' => $sesudah,
            'alamat_ip' => request()?->ip(),
            'created_at' => now(),
        ]);
    }
}
