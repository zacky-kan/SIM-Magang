<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Pengajuan */
class PengajuanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nomor' => $this->nomor,
            'jenis' => $this->jenis->value,
            'judul' => $this->judul,
            'tgl_mulai' => $this->tgl_mulai?->toDateString(),
            'tgl_selesai' => $this->tgl_selesai?->toDateString(),
            'status' => ['value' => $this->status->value, 'label' => $this->status->label()],
            'versi' => $this->versi,
            'catatan_revisi' => $this->catatan_revisi,
            'batas_revisi' => $this->batas_revisi?->toDateString(),
            'alasan_penolakan' => $this->alasan_penolakan,
            'diajukan_at' => $this->diajukan_at?->toIso8601String(),
            'diverifikasi_at' => $this->diverifikasi_at?->toIso8601String(),
            'diputuskan_at' => $this->diputuskan_at?->toIso8601String(),
            'instansi' => $this->whenLoaded('instansi', fn () => [
                'id' => $this->instansi->id,
                'nama' => $this->instansi->nama,
            ]),
            'jumlah_peserta' => $this->whenCounted('peserta'),
            'dokumen' => PengajuanDokumenResource::collection($this->whenLoaded('dokumenAktif')),
            'peserta' => PesertaResource::collection($this->whenLoaded('peserta')),
            'tagihan' => $this->whenLoaded('tagihan', fn () => $this->tagihan ? new TagihanResource($this->tagihan) : null),
            // true => penjadwalan boleh dilanjutkan (tanpa menunggu rekonsiliasi)
            'pembayaran_valid' => $this->when($this->relationLoaded('tagihan'), fn () => $this->pembayaranValid()),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
