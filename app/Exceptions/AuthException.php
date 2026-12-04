<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Galat autentikasi/akun dengan kode HTTP eksplisit (401, 403, 422, 429, ...). */
class AuthException extends RuntimeException
{
    public function __construct(string $message, private readonly int $status = 422, private readonly array $headers = [])
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], $this->status, $this->headers);
    }
}
