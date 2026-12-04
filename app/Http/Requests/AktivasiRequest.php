<?php

namespace App\Http\Requests;

use App\Support\AturanPassword;

/** /auth/activate/check (hanya token) dan /auth/activate (token + kata sandi baru). */
class AktivasiRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $aturan = ['token' => ['required', 'string', 'max:128']];

        if ($this->routeIs('auth.activate')) {
            $aturan['password'] = ['required', 'confirmed', AturanPassword::baku()];
        }

        return $aturan;
    }
}
