<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Tagihan */
class TagihanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor' => $this->nomor,
            'pengajuan_id' => $this->pengajuan_id,
            'nominal' => $this->nominal,
            'jatuh_tempo' => $this->jatuh_tempo?->toDateString(),
            'rekening_tujuan' => $this->rekening_tujuan,
            'keterangan' => $this->keterangan,
            'status' => $this->status->value,
            'pembayaran' => PembayaranResource::collection($this->whenLoaded('pembayaran')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
