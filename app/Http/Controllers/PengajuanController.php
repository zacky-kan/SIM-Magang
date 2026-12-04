<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    public function index()
    {
        return response()->json([
            'success' => true,
            'message' => 'Daftar pengajuan berhasil diakses',
            'data' => []
        ]);
    }

    public function store(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'Endpoint tambah pengajuan berhasil diakses'
        ], 201);
    }

    public function show(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Detail pengajuan',
            'id' => $id
        ]);
    }

    public function update(Request $request, string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Endpoint update pengajuan berhasil diakses',
            'id' => $id
        ]);
    }

    public function destroy(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Endpoint hapus pengajuan berhasil diakses',
            'id' => $id
        ]);
    }

    public function submit(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil disubmit',
            'id' => $id
        ]);
    }

    public function revisi(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil direvisi',
            'id' => $id
        ]);
    }

    public function verifikasi(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Pengajuan berhasil diverifikasi',
            'id' => $id
        ]);
    }

    public function keputusan(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Keputusan pengajuan berhasil diproses',
            'id' => $id
        ]);
    }

    public function riwayat(string $id)
    {
        return response()->json([
            'success' => true,
            'message' => 'Riwayat pengajuan berhasil diakses',
            'id' => $id,
            'data' => []
        ]);
    }
}