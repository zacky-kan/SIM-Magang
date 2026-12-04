<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreTagihanRequest;
use App\Http\Requests\UnggahBuktiRequest;
use App\Http\Resources\PembayaranResource;
use App\Http\Resources\TagihanResource;
use App\Models\Pengajuan;
use App\Models\Tagihan;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;

class TagihanController extends ApiController
{
    public function __construct(private readonly PembayaranService $service)
    {
    }

    /** GET /pengajuan/{id}/tagihan */
    public function show(Pengajuan $pengajuan): TagihanResource
    {
        $this->authorize('view', $pengajuan);

        return new TagihanResource($pengajuan->tagihan()->with('pembayaran')->firstOrFail());
    }

    /** POST /pengajuan/{id}/tagihan — Admin menerbitkan tagihan (pengajuan harus disetujui) */
    public function store(StoreTagihanRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('verifikasi', $pengajuan); // hanya Admin

        $tagihan = $this->service->terbitkanTagihan($pengajuan, $request->user(), $request->validated());

        return (new TagihanResource($tagihan))->response()->setStatusCode(201);
    }

    /** POST /tagihan/{id}/bukti-bayar (multipart: nominal, tgl_transfer, bukti) — Instansi */
    public function unggahBukti(UnggahBuktiRequest $request, Tagihan $tagihan): JsonResponse
    {
        $this->authorize('kelola', $tagihan->pengajuan);

        $pembayaran = $this->service->unggahBukti($tagihan, $request->user(), $request->validated(), $request->file('bukti'));

        return (new PembayaranResource($pembayaran))->response()->setStatusCode(201);
    }
}
