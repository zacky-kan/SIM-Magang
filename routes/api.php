<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PengajuanDokumenController;
use App\Http\Controllers\PengajuanPesertaController;
use App\Http\Controllers\AdendumController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\PembayaranController;

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API SIM-Magang berhasil berjalan!'
    ]);
});

Route::middleware(['auth:sanctum', 'throttle:120,1'])
    ->prefix('v1')
    ->group(function () {

        // Pengajuannnnnnnnn
        Route::apiResource('pengajuan', PengajuanController::class);

        Route::prefix('pengajuan/{pengajuan}')->group(function () {

            Route::post('submit', [PengajuanController::class, 'submit']);
            Route::post('revisi', [PengajuanController::class, 'revisi']);

            Route::post('verifikasi', [PengajuanController::class, 'verifikasi'])
                ->middleware('role:admin');

            Route::post('keputusan', [PengajuanController::class, 'keputusan'])
                ->middleware('role:super_admin');

            Route::get('riwayat', [PengajuanController::class, 'riwayat']);


            
            Route::get('dokumen', [PengajuanDokumenController::class, 'index']);
            Route::post('dokumen', [PengajuanDokumenController::class, 'store']);
            Route::delete('dokumen/{dokumen}', [PengajuanDokumenController::class, 'destroy']);
            Route::get('dokumen/{dokumen}/download', [PengajuanDokumenController::class, 'download']);


            // 
            Route::get('peserta', [PengajuanPesertaController::class, 'index']);
            Route::post('peserta', [PengajuanPesertaController::class, 'store']);
            Route::post('peserta/import', [PengajuanPesertaController::class, 'import']);
            Route::put('peserta/{peserta}', [PengajuanPesertaController::class, 'update']);
            Route::delete('peserta/{peserta}', [PengajuanPesertaController::class, 'destroy']);

            Route::post(
                'peserta/{peserta}/verifikasi',
                [PengajuanPesertaController::class, 'verifikasi']
            )->middleware('role:admin');


            
            Route::get('adendum', [AdendumController::class, 'index']);
            Route::post('adendum', [AdendumController::class, 'store']);


            
            Route::get('tagihan', [TagihanController::class, 'show']);
            Route::post('tagihan', [TagihanController::class, 'store'])
                ->middleware('role:admin');
        });


   
        Route::get('adendum/{adendum}', [AdendumController::class, 'show']);

        Route::post(
            'adendum/{adendum}/revisi',
            [AdendumController::class, 'revisi']
        );

        Route::post(
            'adendum/{adendum}/verifikasi',
            [AdendumController::class, 'verifikasi']
        )->middleware('role:admin');

        Route::post(
            'adendum/{adendum}/keputusan',
            [AdendumController::class, 'keputusan']
        )->middleware('role:super_admin');

        Route::get(
            'adendum/{adendum}/surat',
            [AdendumController::class, 'surat']
        );


        
        Route::post(
            'tagihan/{tagihan}/bukti-bayar',
            [TagihanController::class, 'unggahBukti']
        );

        Route::get(
            'pembayaran',
            [PembayaranController::class, 'index']
        )->middleware('role:admin|keuangan');

        Route::get(
            'pembayaran/{pembayaran}',
            [PembayaranController::class, 'show']
        );

        Route::get(
            'pembayaran/{pembayaran}/bukti',
            [PembayaranController::class, 'bukti']
        );

        Route::post(
            'pembayaran/{pembayaran}/verifikasi',
            [PembayaranController::class, 'verifikasi']
        )->middleware('role:admin');

        Route::post(
            'pembayaran/{pembayaran}/rekonsiliasi',
            [PembayaranController::class, 'rekonsiliasi']
        )->middleware('role:keuangan');
    });