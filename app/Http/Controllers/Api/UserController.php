<?php

namespace App\Http\Controllers\Api;

use App\Enums\AkunStatus;
use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateRolesRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AkunService;
use App\Support\PeranAkses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class UserController extends ApiController
{
    public function __construct(private readonly AkunService $akun)
    {
    }

    /** GET /users — filter: role, status, instansi_id, q, per_page. Admin hanya melihat akun yang boleh dikelolanya. */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $request->validate([
            'role' => ['nullable', Rule::in(PeranAkses::semua())],
            'status' => ['nullable', Rule::enum(AkunStatus::class)],
            'instansi_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $actor = $request->user();

        $query = User::query()
            ->with(['roles', 'pegawai.instansi'])
            ->when(! $actor->hasRole('super_admin'), function ($q) use ($actor) {
                $boleh = PeranAkses::dapatDibuatOleh($actor);
                $q->whereHas('roles', fn ($r) => $r->whereIn('name', $boleh))
                    ->whereDoesntHave('roles', fn ($r) => $r->whereNotIn('name', $boleh));
            })
            ->when($request->query('role'), fn ($q, $v) => $q->whereHas('roles', fn ($r) => $r->where('name', $v)))
            ->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('instansi_id'), fn ($q, $v) => $q->whereHas('pegawai', fn ($p) => $p->where('instansi_id', $v)))
            ->when($request->query('q'), function ($q, $v) {
                $q->where(fn ($w) => $w->where('name', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%"));
            })
            ->orderBy('name');

        return UserResource::collection($query->paginate((int) $request->query('per_page', 15))->withQueryString());
    }

    /** POST /users — buat akun TANPA kata sandi; tautan aktivasi dikirim ke email */
    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('buat', [User::class, $request->validated('role')]);

        [$user, $terkirim] = $this->akun->buat($request->user(), $request->validated());

        return (new UserResource($user))
            ->additional(['aktivasi_terkirim' => $terkirim])
            ->response()
            ->setStatusCode(201);
    }

    /** GET /users/{id} */
    public function show(User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user->load(['roles', 'pegawai.instansi']));
    }

    /** PUT /users/{id} — nama, NIP, jabatan, instansi; email hanya sebelum aktivasi */
    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        return new UserResource($this->akun->perbarui($user, $request->validated()));
    }

    /** PUT /users/{id}/roles { roles: [...], instansi_id? } — sesi user dicabut agar login ulang */
    public function updateRoles(UpdateRolesRequest $request, User $user): UserResource
    {
        $this->authorize('ubahPeran', [$user, $request->validated('roles')]);

        return new UserResource($this->akun->ubahPeran(
            $request->user(),
            $user,
            $request->validated('roles'),
            $request->validated('instansi_id'),
        ));
    }

    /** POST /users/{id}/resend-activation — token lama otomatis hangus */
    public function kirimUlangAktivasi(User $user): JsonResponse
    {
        $this->authorize('update', $user);

        $terkirim = $this->akun->kirimUlangAktivasi($user);

        return response()->json([
            'message' => $terkirim ? 'Tautan aktivasi baru telah dikirim.' : 'Tautan dibuat, tetapi email gagal terkirim. Coba lagi.',
            'aktivasi_terkirim' => $terkirim,
        ]);
    }

    /** POST /users/{id}/deactivate — akun dinonaktifkan & seluruh sesi dicabut */
    public function nonaktifkan(Request $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        return new UserResource($this->akun->nonaktifkan($request->user(), $user));
    }

    /** POST /users/{id}/reactivate */
    public function aktifkanKembali(User $user): UserResource
    {
        $this->authorize('update', $user);

        return new UserResource($this->akun->aktifkanKembali($user));
    }
}
