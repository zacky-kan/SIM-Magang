<?php

namespace App\Http\Requests;

use App\Enums\JenisAdendum;
use Illuminate\Validation\Rule;

/** Dipakai untuk mengajukan adendum (POST) dan memperbaikinya setelah "Perlu Revisi" (route adendum.revisi). */
class StoreAdendumRequest extends ApiFormRequest
{
    public function rules(): array
    {
        $revisi = $this->routeIs('adendum.revisi');
        $wajib = $revisi ? 'sometimes' : 'required';

        return [
            'jenis_perubahan' => [$wajib, Rule::enum(JenisAdendum::class)],
            'keterangan' => [$wajib, 'string', 'max:2000'],
            'tgl_mulai_baru' => ['required_if:jenis_perubahan,ubah_waktu', 'nullable', 'date'],
            'tgl_selesai_baru' => ['required_if:jenis_perubahan,ubah_waktu', 'nullable', 'date', 'after:tgl_mulai_baru'],
            'peserta_baru' => ['required_if:jenis_perubahan,tambah_peserta', 'nullable', 'array', 'min:1', 'max:200'],
            'peserta_baru.*.nama' => ['required_with:peserta_baru', 'string', 'max:255'],
            'peserta_baru.*.nim' => ['required_with:peserta_baru', 'string', 'max:50', 'distinct'],
            'peserta_baru.*.prodi' => ['nullable', 'string', 'max:255'],
            'peserta_baru.*.email' => ['nullable', 'email', 'max:255'],
            'peserta_baru.*.no_hp' => ['nullable', 'string', 'max:30'],
        ] + $this->aturanBerkas('surat', ! $revisi);
    }
}
