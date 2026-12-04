<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Adendum */
class AdendumResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'pengajuan_id' => $this->pengajuan_id,
            'jenis_perubahan' => $this->jenis_perubahan->value,
            'keterangan' => $this->keterangan,
            'tgl_mulai_baru' => $this->tgl_mulai_baru?->toDateString(),
            'tgl_selesai_baru' => $this->tgl_selesai_baru?->toDateString(),
            'peserta_baru' => $this->peserta_baru,
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'catatan_revisi' => $this->catatan_revisi,
            'batas_revisi' => $this->batas_revisi?->toDateString(),
            'alasan_penolakan' => $this->alasan_penolakan,
            'surat_nama' => $this->surat_nama,
            'surat_url' => url("/api/v1/adendum/{$this->id}/surat"),
            'diverifikasi_at' => $this->diverifikasi_at?->toIso8601String(),
            'diputuskan_at' => $this->diputuskan_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
