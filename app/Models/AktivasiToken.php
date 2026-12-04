<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AktivasiToken extends Model
{
    use MassPrunable;

    protected $table = 'aktivasi_token';
    public $timestamps = false;

    protected $fillable = ['user_id', 'token_hash', 'expires_at'];

    protected $casts = ['expires_at' => 'datetime', 'used_at' => 'datetime', 'created_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Dibersihkan otomatis oleh `php artisan model:prune` (jadwalkan harian). */
    public function prunable(): Builder
    {
        return static::where('expires_at', '<', now()->subDays(7));
    }
}
