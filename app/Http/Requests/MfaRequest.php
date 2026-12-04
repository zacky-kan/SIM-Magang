<?php

namespace App\Http\Requests;

/** Dipakai untuk /auth/mfa/verify (dengan kode) dan /auth/mfa/resend (tanpa kode). */
class MfaRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'mfa_token' => ['required', 'string', 'max:64'],
            'kode' => [$this->routeIs('auth.mfa.verify') ? 'required' : 'nullable', 'digits:6'],
        ];
    }
}
