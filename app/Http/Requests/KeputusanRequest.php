<?php

namespace App\Http\Requests;

/** Dipakai untuk keputusan Super Admin/Direktur pada pengajuan dan adendum. */
class KeputusanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'keputusan' => ['required', 'in:setuju,tolak'],
            'alasan' => ['required_if:keputusan,tolak', 'nullable', 'string', 'max:2000'],
        ];
    }
}
