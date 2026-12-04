<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama' => $this->name,
            'email' => $this->email,
            'status' => $this->status ? ['value' => $this->status->value, 'label' => $this->status->label()] : null,
            'peran' => $this->getRoleNames()->values(),
            'wajib_mfa' => $this->wajibMfa(),
            'pegawai' => $this->whenLoaded('pegawai', fn () => $this->pegawai ? [
                'nip' => $this->pegawai->nip,
                'jabatan' => $this->pegawai->jabatan,
                'instansi_id' => $this->pegawai->instansi_id,
                'instansi' => $this->pegawai->relationLoaded('instansi') && $this->pegawai->instansi
                    ? ['id' => $this->pegawai->instansi->id, 'nama' => $this->pegawai->instansi->nama]
                    : null,
            ] : null),
            'diaktifkan_at' => $this->diaktifkan_at?->toIso8601String(),
            'terakhir_login_at' => $this->terakhir_login_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
