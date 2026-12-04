<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Peserta */
class PesertaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->nama,
            'nim' => $this->nim,
            'prodi' => $this->prodi,
            'email' => $this->email,
            'no_hp' => $this->no_hp,
            'status' => $this->whenPivotLoaded('pengajuan_peserta', fn () => $this->pivot->status),
            'catatan' => $this->whenPivotLoaded('pengajuan_peserta', fn () => $this->pivot->catatan),
        ];
    }
}
