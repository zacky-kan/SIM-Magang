<?php

namespace App\Http\Requests;

class PesertaRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $wajib = $this->isMethod('PUT') || $this->isMethod('PATCH') ? 'sometimes' : 'required';

        return [
            'nama' => [$wajib, 'string', 'max:255'],
            'nim' => [$wajib, 'string', 'max:50'],
            'prodi' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'no_hp' => ['nullable', 'string', 'max:30'],
        ];
    }
}
