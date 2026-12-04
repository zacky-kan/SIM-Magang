<?php

namespace App\Http\Requests;

class ImportPesertaRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'peserta' => ['required', 'array', 'min:1', 'max:200'],
            'peserta.*.nama' => ['required', 'string', 'max:255'],
            'peserta.*.nim' => ['required', 'string', 'max:50', 'distinct'],
            'peserta.*.prodi' => ['nullable', 'string', 'max:255'],
            'peserta.*.email' => ['nullable', 'email', 'max:255'],
            'peserta.*.no_hp' => ['nullable', 'string', 'max:30'],
        ];
    }
}
