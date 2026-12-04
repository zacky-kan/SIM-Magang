<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PengajuanDokumen */
class PengajuanDokumenResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'jenis' => $this->jenis->value,
            'jenis_label' => $this->jenis->label(),
            'nama_asli' => $this->nama_asli,
            'mime' => $this->mime,
            'ukuran' => $this->ukuran,
            'versi' => $this->versi,
            'aktif' => $this->aktif,
            'unduh_url' => url("/api/v1/pengajuan/{$this->pengajuan_id}/dokumen/{$this->id}/download"),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
