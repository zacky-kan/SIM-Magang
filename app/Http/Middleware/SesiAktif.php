<?php

namespace App\Http\Middleware;

use App\Enums\AkunStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipasang SETELAH auth:sanctum.
 *  1. Menolak akun yang bukan 'aktif' (mis. dinonaktifkan saat token masih beredar).
 *  2. Batas idle: token dicabut bila tidak ada aktivitas selama akses.sesi.idle_menit.
 *     (Umur mutlak token diatur lewat expires_at saat token dibuat.)
 * Catatan: idle disimpan di Cache -> pada multi-server gunakan cache bersama (redis/database).
 */
class SesiAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // status null hanya mungkin pada instance yang belum di-refresh (mis. di test); dari DB selalu terisi.
        if ($user && $user->status !== null && $user->status !== AkunStatus::Aktif) {
            return response()->json(['message' => 'Akun tidak aktif.'], 403);
        }

        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $kunci = 'sesi:'.$token->id;

            if (! Cache::has($kunci)) {
                $token->delete();

                return response()->json(['message' => 'Sesi berakhir karena tidak ada aktivitas. Silakan login kembali.'], 401);
            }

            Cache::put($kunci, now()->timestamp, now()->addMinutes((int) config('akses.sesi.idle_menit')));
        }

        return $next($request);
    }
}
