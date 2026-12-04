<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

class AturanPassword
{
    public static function baku(): Password
    {
        $aturan = Password::min((int) config('akses.password.min'))->mixedCase()->numbers();

        return config('akses.password.cek_bocor') ? $aturan->uncompromised() : $aturan;
    }
}
