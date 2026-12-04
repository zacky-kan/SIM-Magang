<?php

namespace App\Http\Requests;

/** Dipakai untuk verifikasi Admin pada pengajuan dan adendum. */
class VerifikasiRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'hasil' => ['required', 'in:lengkap,perlu_revisi'],
            'catatan' => ['required_if:hasil,perlu_revisi', 'nullable', 'string', 'max:2000'],
            'batas_revisi' => ['required_if:hasil,perlu_revisi', 'nullable', 'date', 'after:today'],
        ];
    }
}
