<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Pembayaran */
class PembayaranResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tagihan_id' => $this->tagihan_id,
            'nominal' => $this->nominal,
            'tgl_transfer' => $this->tgl_transfer?->toDateString(),
            'status' => $this->status->value,
            'catatan' => $this->catatan,
            'bukti_nama' => $this->bukti_nama,
            'bukti_url' => url("/api/v1/pembayaran/{$this->id}/bukti"),
            'diverifikasi_at' => $this->diverifikasi_at?->toIso8601String(),
            'direkonsiliasi_at' => $this->direkonsiliasi_at?->toIso8601String(),
            'catatan_rekonsiliasi' => $this->catatan_rekonsiliasi,
            'tagihan' => $this->whenLoaded('tagihan', fn () => new TagihanResource($this->tagihan)),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
