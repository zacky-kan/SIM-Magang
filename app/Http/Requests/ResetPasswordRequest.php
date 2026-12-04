<?php

namespace App\Http\Requests;

use App\Support\AturanPassword;

class ResetPasswordRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', AturanPassword::baku()],
        ];
    }
}
