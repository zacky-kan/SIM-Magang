<?php

namespace App\Http\Requests;

class VerifikasiPesertaRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'hasil' => ['required', 'in:terverifikasi,ditolak'],
            'catatan' => ['required_if:hasil,ditolak', 'nullable', 'string', 'max:1000'],
        ];
    }
}
