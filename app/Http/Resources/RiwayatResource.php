<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\PengajuanRiwayat */
class RiwayatResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'versi' => $this->versi,
            'aksi' => $this->aksi,
            'dari_status' => $this->dari_status,
            'ke_status' => $this->ke_status,
            'catatan' => $this->catatan,
            'oleh' => $this->whenLoaded('user', fn () => $this->user ? ['id' => $this->user->id, 'nama' => $this->user->name] : null),
            'snapshot' => $this->snapshot,
            'waktu' => $this->created_at?->toIso8601String(),
        ];
    }
}
