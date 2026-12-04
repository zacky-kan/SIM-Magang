<?php

namespace App\Http\Controllers\Api;

use App\Enums\JenisDokumen;
use App\Http\Requests\UploadDokumenRequest;
use App\Http\Resources\PengajuanDokumenResource;
use App\Models\Pengajuan;
use App\Models\PengajuanDokumen;
use App\Services\Auditor;
use App\Services\PengajuanWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanDokumenController extends ApiController
{
    public function __construct(private readonly PengajuanWorkflow $workflow)
    {
    }

    /** GET /pengajuan/{id}/dokumen — dokumen aktif */
    public function index(Pengajuan $pengajuan): AnonymousResourceCollection
    {
        $this->authorize('view', $pengajuan);

        return PengajuanDokumenResource::collection($pengajuan->dokumenAktif()->latest('id')->get());
    }

    /**
     * POST /pengajuan/{id}/dokumen (multipart: jenis, file)
     * Mengunggah jenis yang sama menggantikan dokumen aktif sebelumnya (yang lama tetap tersimpan sebagai riwayat).
     */
    public function store(UploadDokumenRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);

        $jenis = JenisDokumen::from($request->validated('jenis'));
        $file = $request->file('file');

        $dokumen = DB::transaction(function () use ($pengajuan, $jenis, $file, $request) {
            if ($jenis !== JenisDokumen::Lainnya) {
                $pengajuan->dokumen()->where('jenis', $jenis->value)->where('aktif', true)->update(['aktif' => false]);
            }

            $dokumen = $pengajuan->dokumen()->create([
                'jenis' => $jenis->value,
                'nama_asli' => $file->getClientOriginalName(),
                'path' => $file->store("pengajuan/{$pengajuan->id}", config('pengajuan.disk')),
                'mime' => $file->getClientMimeType(),
                'ukuran' => $file->getSize(),
                'versi' => $pengajuan->versi,
                'aktif' => true,
                'diunggah_oleh' => $request->user()->id,
            ]);

            Auditor::catat('pengajuan.dokumen_unggah', $dokumen, null, ['jenis' => $jenis->value, 'nama' => $dokumen->nama_asli]);

            return $dokumen;
        });

        return (new PengajuanDokumenResource($dokumen))->response()->setStatusCode(201);
    }

    /** DELETE /pengajuan/{id}/dokumen/{dokumen} — menonaktifkan (berkas tetap disimpan untuk jejak audit) */
    public function destroy(Pengajuan $pengajuan, PengajuanDokumen $dokumen): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);
        $this->pastikanMilik($pengajuan, $dokumen);

        $dokumen->update(['aktif' => false]);
        Auditor::catat('pengajuan.dokumen_hapus', $dokumen, ['aktif' => true], ['aktif' => false]);

        return response()->json(null, 204);
    }

    /** GET /pengajuan/{id}/dokumen/{dokumen}/download */
    public function download(Pengajuan $pengajuan, PengajuanDokumen $dokumen): StreamedResponse
    {
        $this->authorize('view', $pengajuan);
        $this->pastikanMilik($pengajuan, $dokumen);

        return Storage::disk(config('pengajuan.disk'))->download($dokumen->path, $dokumen->nama_asli);
    }

    private function pastikanMilik(Pengajuan $pengajuan, PengajuanDokumen $dokumen): void
    {
        abort_unless($dokumen->pengajuan_id === $pengajuan->id, 404);
    }
}
