<?php

namespace App\Http\Requests;

class UnggahBuktiRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'nominal' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'tgl_transfer' => ['required', 'date', 'before_or_equal:today'],
        ] + $this->aturanBerkas('bukti');
    }
}
