<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatusPembayaran;
use App\Http\Resources\PembayaranResource;
use App\Models\Pembayaran;
use App\Services\PembayaranService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PembayaranController extends ApiController
{
    public function __construct(private readonly PembayaranService $service)
    {
    }


    public function index(Request $request): AnonymousResourceCollection
    {
        $request->validate([
            'status' => ['nullable', Rule::enum(StatusPembayaran::class)],
            'belum_rekonsiliasi' => ['nullable', 'boolean'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Pembayaran::query()
            ->with('tagihan.pengajuan')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->boolean('belum_rekonsiliasi'), fn ($q) => $q
                ->where('status', StatusPembayaran::Valid->value)
                ->whereNull('direkonsiliasi_at'))
            ->latest('id');

        return PembayaranResource::collection($query->paginate((int) $request->query('per_page', 15))->withQueryString());
    }

    /** GET /pembayaran/{id} */
    public function show(Pembayaran $pembayaran): PembayaranResource
    {
        $this->authorize('view', $pembayaran->tagihan->pengajuan);

        return new PembayaranResource($pembayaran->load('tagihan'));
    }

    /** POST /pembayaran/{id}/verifikasi — Admin. Body: hasil (valid|ditolak), catatan */
    public function verifikasi(Request $request, Pembayaran $pembayaran): PembayaranResource
    {
        $data = $request->validate([
            'hasil' => ['required', 'in:valid,ditolak'],
            'catatan' => ['required_if:hasil,ditolak', 'nullable', 'string', 'max:1000'],
        ]);

        return new PembayaranResource(
            $this->service->verifikasi($pembayaran, $request->user(), $data['hasil'] === 'valid', $data['catatan'] ?? null)
        );
    }

    /** POST /pembayaran/{id}/rekonsiliasi — Bagian Keuangan */
    public function rekonsiliasi(Request $request, Pembayaran $pembayaran): PembayaranResource
    {
        $data = $request->validate(['catatan' => ['nullable', 'string', 'max:1000']]);

        return new PembayaranResource(
            $this->service->rekonsiliasi($pembayaran, $request->user(), $data['catatan'] ?? null)
        );
    }

    /** GET /pembayaran/{id}/bukti */
    public function bukti(Pembayaran $pembayaran): StreamedResponse
    {
        $this->authorize('view', $pembayaran->tagihan->pengajuan);

        return Storage::disk(config('pengajuan.disk'))->download($pembayaran->bukti_path, $pembayaran->bukti_nama);
    }
}
