<?php

namespace App\Http\Requests;

use App\Enums\JenisPengajuan;
use Illuminate\Validation\Rule;

class UpdatePengajuanRequest extends ApiFormRequest
{
    public function rules(): array
    {
        return [
            'jenis' => ['sometimes', Rule::enum(JenisPengajuan::class)],
            'judul' => ['sometimes', 'string', 'max:255'],
            'tgl_mulai' => ['sometimes', 'date', 'after_or_equal:today'],
            'tgl_selesai' => ['sometimes', 'date'],
        ];
    }
}
