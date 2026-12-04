<?php

namespace App\Http\Controllers\Api;

use App\Enums\PengajuanStatus;
use App\Exceptions\AlurException;
use App\Http\Requests\KeputusanRequest;
use App\Http\Requests\StorePengajuanRequest;
use App\Http\Requests\UpdatePengajuanRequest;
use App\Http\Requests\VerifikasiRequest;
use App\Http\Resources\PengajuanResource;
use App\Http\Resources\RiwayatResource;
use App\Models\Pengajuan;
use App\Models\PengajuanRiwayat;
use App\Services\Auditor;
use App\Services\PengajuanWorkflow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PengajuanController extends ApiController
{
    public function __construct(private readonly PengajuanWorkflow $workflow)
    {
    }

    /** GET /pengajuan — filter: status, jenis, instansi_id (staf), q, dari, sampai, per_page */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Pengajuan::class);

        $request->validate([
            'status' => ['nullable', Rule::enum(PengajuanStatus::class)],
            'jenis' => ['nullable', 'in:magang,praktik,pelatihan'],
            'instansi_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $user = $request->user();
        $staf = $user->hasAnyRole(['admin', 'super_admin', 'keuangan']);

        $query = Pengajuan::query()
            ->untukUser($user)
            ->with('instansi')
            ->withCount('peserta')
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('jenis'), fn ($q, $v) => $q->where('jenis', $v))
            ->when($staf && $request->query('instansi_id'), fn ($q) => $q->where('instansi_id', $request->query('instansi_id')))
            ->when($request->query('q'), function ($q, $v) {
                $q->where(fn ($w) => $w->where('nomor', 'like', "%{$v}%")->orWhere('judul', 'like', "%{$v}%"));
            })
            ->when($request->query('dari'), fn ($q, $v) => $q->whereDate('tgl_mulai', '>=', $v))
            ->when($request->query('sampai'), fn ($q, $v) => $q->whereDate('tgl_mulai', '<=', $v))
            ->latest('id');

        return PengajuanResource::collection(
            $query->paginate((int) $request->query('per_page', 15))->withQueryString()
        );
    }

    /** POST /pengajuan — membuat draft. Instansi diambil dari akun pembuat. */
    public function store(StorePengajuanRequest $request): JsonResponse
    {
        $this->authorize('create', Pengajuan::class);
        $user = $request->user();

        $pengajuan = DB::transaction(function () use ($request, $user) {
            $p = Pengajuan::create($request->validated() + [
                'instansi_id' => $user->instansiId(),
                'dibuat_oleh' => $user->id,
            ])->refresh();

            PengajuanRiwayat::catat($p, 'dibuat', null, $p->status->value, $user->id);
            Auditor::catat('pengajuan.buat', $p, null, ['nomor' => $p->nomor, 'judul' => $p->judul]);

            return $p;
        });

        return (new PengajuanResource($pengajuan->load('instansi')))->response()->setStatusCode(201);
    }

    /** GET /pengajuan/{id} */
    public function show(Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('view', $pengajuan);

        return new PengajuanResource($pengajuan->load(['instansi', 'dokumenAktif', 'peserta', 'tagihan.pembayaran']));
    }

    /** PUT /pengajuan/{id} — hanya saat draft / perlu_revisi. */
    public function update(UpdatePengajuanRequest $request, Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('kelola', $pengajuan);
        $this->workflow->pastikanBisaDiedit($pengajuan);

        $pengajuan->fill($request->validated());

        if ($pengajuan->tgl_selesai->lte($pengajuan->tgl_mulai)) {
            throw ValidationException::withMessages(['tgl_selesai' => ['Tanggal selesai harus setelah tanggal mulai.']]);
        }

        $sebelum = Arr::only($pengajuan->getOriginal(), array_keys($pengajuan->getDirty()));
        $pengajuan->save();
        Auditor::catat('pengajuan.ubah', $pengajuan, $sebelum, $pengajuan->getChanges());

        return new PengajuanResource($pengajuan->load('instansi'));
    }

    /** DELETE /pengajuan/{id} — hanya draft (soft delete). */
    public function destroy(Pengajuan $pengajuan): JsonResponse
    {
        $this->authorize('kelola', $pengajuan);

        if ($pengajuan->status !== PengajuanStatus::Draft) {
            throw new AlurException('Hanya pengajuan berstatus Draft yang dapat dihapus.');
        }

        Auditor::catat('pengajuan.hapus', $pengajuan, ['nomor' => $pengajuan->nomor], null);
        $pengajuan->delete();

        return response()->json(null, 204);
    }

    /** POST /pengajuan/{id}/submit — draft → diajukan */
    public function submit(Request $request, Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('kelola', $pengajuan);

        return new PengajuanResource($this->workflow->submit($pengajuan, $request->user()));
    }

    /** POST /pengajuan/{id}/revisi — perlu_revisi → diajukan (setelah unggah ulang dokumen) */
    public function revisi(Request $request, Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('kelola', $pengajuan);

        return new PengajuanResource($this->workflow->revisi($pengajuan, $request->user()));
    }

    /** POST /pengajuan/{id}/verifikasi — Admin */
    public function verifikasi(VerifikasiRequest $request, Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('verifikasi', $pengajuan);

        $data = $request->validated();

        return new PengajuanResource($this->workflow->verifikasi(
            $pengajuan,
            $request->user(),
            $data['hasil'],
            $data['catatan'] ?? null,
            $data['batas_revisi'] ?? null,
        ));
    }

    /** POST /pengajuan/{id}/keputusan — Super Admin/Direktur */
    public function keputusan(KeputusanRequest $request, Pengajuan $pengajuan): PengajuanResource
    {
        $this->authorize('putuskan', $pengajuan);

        $data = $request->validated();

        return new PengajuanResource($this->workflow->putuskan(
            $pengajuan,
            $request->user(),
            $data['keputusan'],
            $data['alasan'] ?? null,
        ));
    }

    /** GET /pengajuan/{id}/riwayat — riwayat status & versi */
    public function riwayat(Pengajuan $pengajuan): AnonymousResourceCollection
    {
        $this->authorize('view', $pengajuan);

        return RiwayatResource::collection($pengajuan->riwayat()->with('user')->get());
    }
}
