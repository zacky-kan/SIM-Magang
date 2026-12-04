<?php

namespace App\Http\Controllers\Api;

use App\Enums\PengajuanStatus;
use App\Exceptions\AlurException;
use App\Http\Requests\ImportPesertaRequest;
use App\Http\Requests\PesertaRequest;
use App\Http\Requests\VerifikasiPesertaRequest;
use App\Http\Resources\PesertaResource;
use App\Models\Pengajuan;
use App\Models\Peserta;
use App\Services\Auditor;
use App\Services\PengajuanWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Peserta pada sebuah pengajuan. Instansi mengelola saat draft/perlu_revisi;
 * setelah disetujui, penambahan peserta dilakukan lewat ADENDUM.
 */
class PengajuanPesertaController extends ApiController
{
    public function __construct(private readonly PengajuanWorkflow $workflow)
    {
    }

    /** GET /pengajuan/{id}/peserta */
    public function index(Pengajuan $pengajuan): AnonymousResourceCollection
    {
        $this->authorize('view', $pengajuan);

        return PesertaResource::collection($pengajuan->peserta()->orderBy('peserta.nama')->get());
    }

    /** POST /pengajuan/{id}/peserta */
    public function store(PesertaRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);

        $peserta = DB::transaction(fn () => $this->daftarkan($pengajuan, $request->validated()));

        return (new PesertaResource($peserta))->response()->setStatusCode(201);
    }

    /** POST /pengajuan/{id}/peserta/import — body JSON: { "peserta": [ {nama, nim, ...}, ... ] } */
    public function import(ImportPesertaRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);

        $hasil = DB::transaction(function () use ($request, $pengajuan) {
            return collect($request->validated('peserta'))
                ->map(fn (array $row) => $this->daftarkan($pengajuan, $row))
                ->values();
        });

        return PesertaResource::collection($hasil)->response()->setStatusCode(201);
    }

    /** PUT /pengajuan/{id}/peserta/{peserta} */
    public function update(PesertaRequest $request, Pengajuan $pengajuan, Peserta $peserta): PesertaResource
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);
        $this->pastikanTerdaftar($pengajuan, $peserta);

        $data = $request->validated();

        if (isset($data['nim']) && $data['nim'] !== $peserta->nim
            && Peserta::where('instansi_id', $peserta->instansi_id)->where('nim', $data['nim'])->exists()) {
            throw ValidationException::withMessages(['nim' => ['NIM sudah dipakai peserta lain di instansi ini.']]);
        }

        $peserta->fill($data)->save();
        Auditor::catat('pengajuan.peserta_ubah', $peserta, null, Arr::only($data, ['nama', 'nim', 'prodi']));

        return new PesertaResource($this->denganPivot($pengajuan, $peserta));
    }

    /** DELETE /pengajuan/{id}/peserta/{peserta} — melepas dari pengajuan (data peserta tetap ada) */
    public function destroy(Pengajuan $pengajuan, Peserta $peserta): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);
        $this->pastikanTerdaftar($pengajuan, $peserta);

        $pengajuan->peserta()->detach($peserta->id);
        Auditor::catat('pengajuan.peserta_lepas', $peserta, ['pengajuan_id' => $pengajuan->id], null);

        return response()->json(null, 204);
    }

    /** POST /pengajuan/{id}/peserta/{peserta}/verifikasi — Admin */
    public function verifikasi(VerifikasiPesertaRequest $request, Pengajuan $pengajuan, Peserta $peserta): PesertaResource
    {
        $this->authorize('verifikasi', $pengajuan);
        $this->pastikanTerdaftar($pengajuan, $peserta);

        if (! in_array($pengajuan->status, [PengajuanStatus::Diajukan, PengajuanStatus::MenungguPersetujuan, PengajuanStatus::Disetujui], true)) {
            throw new AlurException('Peserta hanya dapat diverifikasi setelah pengajuan dikirim.');
        }

        $data = $request->validated();
        $pengajuan->peserta()->updateExistingPivot($peserta->id, [
            'status' => $data['hasil'],
            'catatan' => $data['catatan'] ?? null,
            'diverifikasi_oleh' => $request->user()->id,
        ]);

        Auditor::catat('pengajuan.peserta_verifikasi', $peserta, null, ['hasil' => $data['hasil']]);

        return new PesertaResource($this->denganPivot($pengajuan, $peserta));
    }

    // ------------------------------------------------------------------ helper

    private function daftarkan(Pengajuan $pengajuan, array $data): Peserta
    {
        $peserta = Peserta::updateOrCreate(
            ['instansi_id' => $pengajuan->instansi_id, 'nim' => $data['nim']],
            Arr::only($data, ['nama', 'prodi', 'email', 'no_hp'])
        );

        if ($pengajuan->peserta()->where('peserta.id', $peserta->id)->exists()) {
            throw ValidationException::withMessages(['nim' => ["NIM {$data['nim']} sudah terdaftar pada pengajuan ini."]]);
        }

        $pengajuan->peserta()->attach($peserta->id, ['status' => 'terdaftar']);
        Auditor::catat('pengajuan.peserta_daftar', $peserta, null, ['pengajuan_id' => $pengajuan->id, 'nim' => $peserta->nim]);

        return $this->denganPivot($pengajuan, $peserta);
    }

    private function pastikanTerdaftar(Pengajuan $pengajuan, Peserta $peserta): void
    {
        abort_unless($pengajuan->peserta()->where('peserta.id', $peserta->id)->exists(), 404);
    }

    private function denganPivot(Pengajuan $pengajuan, Peserta $peserta): Peserta
    {
        return $pengajuan->peserta()->where('peserta.id', $peserta->id)->firstOrFail();
    }
}
