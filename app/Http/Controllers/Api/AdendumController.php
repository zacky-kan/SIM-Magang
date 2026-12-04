<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\KeputusanRequest;
use App\Http\Requests\StoreAdendumRequest;
use App\Http\Requests\VerifikasiRequest;
use App\Http\Resources\AdendumResource;
use App\Models\Adendum;
use App\Models\Pengajuan;
use App\Services\AdendumWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdendumController extends ApiController
{
    public function __construct(private readonly AdendumWorkflow $workflow)
    {
    }

    public function index(Pengajuan $pengajuan): AnonymousResourceCollection
    {
        $this->authorize('view', $pengajuan);

        return AdendumResource::collection($pengajuan->adendum()->latest('id')->get());
    }

    
    public function store(StoreAdendumRequest $request, Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);

        $adendum = $this->workflow->ajukan($pengajuan, $request->user(), $request->validated(), $request->file('surat'));

        return (new AdendumResource($adendum))->response()->setStatusCode(201);
    }


    public function show(Adendum $adendum): AdendumResource
    {
        $this->authorize('view', $adendum->pengajuan);

        return new AdendumResource($adendum);
    }

 
    public function revisi(StoreAdendumRequest $request, Adendum $adendum): AdendumResource
    {
        $this->authorize('kelola', $adendum->pengajuan);

        return new AdendumResource(
            $this->workflow->revisi($adendum, $request->user(), $request->validated(), $request->file('surat'))
        );
    }


    public function verifikasi(VerifikasiRequest $request, Adendum $adendum): AdendumResource
    {
        $this->authorize('verifikasi', $adendum->pengajuan);
        $data = $request->validated();

        return new AdendumResource($this->workflow->verifikasi(
            $adendum, $request->user(), $data['hasil'], $data['catatan'] ?? null, $data['batas_revisi'] ?? null
        ));
    }

   
    public function keputusan(KeputusanRequest $request, Adendum $adendum): AdendumResource
    {
        $this->authorize('putuskan', $adendum->pengajuan);
        $data = $request->validated();

        return new AdendumResource($this->workflow->putuskan(
            $adendum, $request->user(), $data['keputusan'], $data['alasan'] ?? null
        ));
    }

  
    public function surat(Adendum $adendum): StreamedResponse
    {
        $this->authorize('view', $adendum->pengajuan);

        return $this->workflow->unduhSurat($adendum);
    }
}
