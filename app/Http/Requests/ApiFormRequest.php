<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Otorisasi dilakukan di controller lewat Policy; kelas ini hanya untuk validasi input. */
abstract class ApiFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function aturanBerkas(string $kunci = 'file', bool $wajib = true): array
    {
        return [
            $kunci => [
                $wajib ? 'required' : 'nullable',
                'file',
                'mimes:'.config('pengajuan.mimes'),
                'max:'.config('pengajuan.maks_ukuran_kb'),
            ],
        ];
    }
}
