
<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\PengajuanController;
use App\Http\Controllers\PengajuanDokumenController;
use App\Http\Controllers\PengajuanPesertaController;
use App\Http\Controllers\AdendumController;
use App\Http\Controllers\TagihanController;
use App\Http\Controllers\PembayaranController;


/*
|--------------------------------------------------------------------------
| API TEST
|--------------------------------------------------------------------------
*/

Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API SIM-Magang berhasil berjalan!'
    ]);
});


/*
|--------------------------------------------------------------------------
| API AUTHENTICATION
|--------------------------------------------------------------------------
|
| Endpoint autentikasi yang dapat diakses tanpa token.
|
*/

Route::prefix('auth')->group(function () {

    // Login
    Route::post('/login', [AuthController::class, 'login']);

    // Verifikasi MFA
    Route::post('/mfa/verify', [AuthController::class, 'mfaVerify']);

    // Kirim ulang kode MFA
    Route::post('/mfa/resend', [AuthController::class, 'mfaResend']);

});


/*
|--------------------------------------------------------------------------
| AUTHENTICATED USER
|--------------------------------------------------------------------------
|
| Endpoint yang membutuhkan token Sanctum dan sesi aktif.
|
*/

Route::middleware([
    'auth:sanctum',
    'sesi.aktif',
    'throttle:120,1'
])->prefix('auth')->group(function () {

    // Informasi user yang sedang login
    Route::get('/me', [AuthController::class, 'me']);

    // Logout perangkat saat ini
    Route::post('/logout', [AuthController::class, 'logout']);

    // Logout semua perangkat
    Route::post('/logout-all', [AuthController::class, 'logoutSemua']);

    // Ubah password
    Route::post('/change-password', [AuthController::class, 'ubahPassword']);

});


/*
|--------------------------------------------------------------------------
| API V1 - SESSION PROTECTED
|--------------------------------------------------------------------------
|
| Seluruh endpoint berikut membutuhkan autentikasi Sanctum,
| sesi aktif, dan pembatasan request.
|
*/

Route::middleware([
    'auth:sanctum',
    'sesi.aktif',
    'throttle:120,1'
])->prefix('v1')->group(function () {


    /*
    |--------------------------------------------------------------------------
    | PENGAJUAN
    |--------------------------------------------------------------------------
    */

    Route::apiResource('pengajuan', PengajuanController::class);

    Route::prefix('pengajuan/{pengajuan}')->group(function () {

        // Submit pengajuan
        Route::post('submit', [PengajuanController::class, 'submit']);

        // Revisi pengajuan
        Route::post('revisi', [PengajuanController::class, 'revisi']);

        // Verifikasi pengajuan
        Route::post('verifikasi', [PengajuanController::class, 'verifikasi'])
            ->middleware('role:admin');

        // Keputusan pengajuan
        Route::post('keputusan', [PengajuanController::class, 'keputusan'])
            ->middleware('role:super_admin');

        // Riwayat pengajuan
        Route::get('riwayat', [PengajuanController::class, 'riwayat']);


        /*
        |--------------------------------------------------------------------------
        | DOKUMEN PENGAJUAN
        |--------------------------------------------------------------------------
        */

        Route::get('dokumen', [PengajuanDokumenController::class, 'index']);

        Route::post('dokumen', [PengajuanDokumenController::class, 'store']);

        Route::delete(
            'dokumen/{dokumen}',
            [PengajuanDokumenController::class, 'destroy']
        );

        Route::get(
            'dokumen/{dokumen}/download',
            [PengajuanDokumenController::class, 'download']
        );


        /*
        |--------------------------------------------------------------------------
        | PESERTA PENGAJUAN
        |--------------------------------------------------------------------------
        */

        Route::get('peserta', [PengajuanPesertaController::class, 'index']);

        Route::post('peserta', [PengajuanPesertaController::class, 'store']);

        Route::post(
            'peserta/import',
            [PengajuanPesertaController::class, 'import']
        );

        Route::put(
            'peserta/{peserta}',
            [PengajuanPesertaController::class, 'update']
        );

        Route::delete(
            'peserta/{peserta}',
            [PengajuanPesertaController::class, 'destroy']
        );

        Route::post(
            'peserta/{peserta}/verifikasi',
            [PengajuanPesertaController::class, 'verifikasi']
        )->middleware('role:admin');


        /*
        |--------------------------------------------------------------------------
        | ADENDUM PENGAJUAN
        |--------------------------------------------------------------------------
        */

        Route::get('adendum', [AdendumController::class, 'index']);

        Route::post('adendum', [AdendumController::class, 'store']);


        /*
        |--------------------------------------------------------------------------
        | TAGIHAN PENGAJUAN
        |--------------------------------------------------------------------------
        */

        Route::get('tagihan', [TagihanController::class, 'show']);

        Route::post('tagihan', [TagihanController::class, 'store'])
            ->middleware('role:admin');

    });


    /*
    |--------------------------------------------------------------------------
    | ADENDUM
    |--------------------------------------------------------------------------
    */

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


    /*
    |--------------------------------------------------------------------------
    | TAGIHAN
    |--------------------------------------------------------------------------
    */

    Route::post(
        'tagihan/{tagihan}/bukti-bayar',
        [TagihanController::class, 'unggahBukti']
    );


    /*
    |--------------------------------------------------------------------------
    | PEMBAYARAN
    |--------------------------------------------------------------------------
    */

    Route::get('pembayaran', [PembayaranController::class, 'index'])
        ->middleware('role:admin|keuangan');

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
