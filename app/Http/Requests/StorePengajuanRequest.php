<?php

namespace App\Http\Requests;

use App\Enums\JenisPengajuan;
use Illuminate\Validation\Rule;

class StorePengajuanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::enum(JenisPengajuan::class)],
            'judul' => ['required', 'string', 'max:255'],
            'tgl_mulai' => ['required', 'date', 'after_or_equal:today'],
            'tgl_selesai' => ['required', 'date', 'after:tgl_mulai'],
        ];
    }
}
