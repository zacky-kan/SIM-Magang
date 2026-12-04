<?php

namespace App\Http\Requests;

use App\Support\PeranAkses;
use Illuminate\Validation\Rule;

class StoreUserRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email:rfc', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', Rule::in(PeranAkses::semua())],
            // Akun koordinator/dosen pembimbing: satu akun per orang di bawah satu institusi (KF-02)
            'instansi_id' => ['required_if:role,instansi', 'nullable', 'integer', 'exists:instansi,id'],
            'nip' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['nullable', 'string', 'max:100'],
        ];
    }
}
