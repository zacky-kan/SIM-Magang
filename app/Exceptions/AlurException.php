<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Dilempar saat aksi tidak valid untuk status saat ini
 * (mis. memverifikasi pengajuan yang masih draft). Dirender sebagai HTTP 409.
 */
class AlurException extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 409);
    }
}
