<?php

namespace App\Http\Requests;

class StoreTagihanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'jatuh_tempo' => ['nullable', 'date', 'after_or_equal:today'],
            'rekening_tujuan' => ['required', 'string', 'max:255'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
