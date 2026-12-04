<?php

namespace App\Http\Requests;

use App\Enums\JenisDokumen;
use Illuminate\Validation\Rule;

class UploadDokumenRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return ['jenis' => ['required', Rule::enum(JenisDokumen::class)]] + $this->aturanBerkas('file');
    }
}
