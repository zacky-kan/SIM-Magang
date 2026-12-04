<?php

namespace App\Http\Requests;

use App\Support\PeranAkses;
use Illuminate\Validation\Rule;

class UpdateRolesRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'roles' => ['required', 'array', 'min:1', 'max:3'],
            'roles.*' => ['required', 'string', 'distinct', Rule::in(PeranAkses::semua())],
            'instansi_id' => ['nullable', 'integer', 'exists:instansi,id'],
        ];
    }
}
