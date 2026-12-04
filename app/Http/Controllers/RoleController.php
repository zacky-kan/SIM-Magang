<?php

namespace App\Http\Controllers\Api;

use App\Support\PeranAkses;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleController extends ApiController
{
    /** GET /roles — peran yang boleh ditetapkan oleh pengguna yang sedang login */
    public function index(Request $request): JsonResponse
    {
        $data = collect(PeranAkses::dapatDibuatOleh($request->user()))->map(fn (string $nama) => [
            'nama' => $nama,
            'label' => config("akses.peran.$nama.label"),
            'wajib_mfa' => (bool) config("akses.peran.$nama.mfa"),
        ])->values();

        return response()->json(['data' => $data]);
    }
}
