<?php

namespace App\Http\Requests;

use App\Support\AturanPassword;

class ChangePasswordRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'different:current_password', AturanPassword::baku()],
        ];
    }
}
