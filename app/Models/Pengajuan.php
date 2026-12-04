<?php

namespace App\Models;

use App\Enums\JenisPengajuan;
use App\Enums\PengajuanStatus;
use App\Enums\StatusTagihan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengajuan extends Model
{
    use SoftDeletes;

    protected $table = 'pengajuan';

    /** Kolom status/verifikasi/keputusan sengaja TIDAK fillable: hanya diubah lewat PengajuanWorkflow. */
    protected $fillable = ['instansi_id', 'dibuat_oleh', 'jenis', 'judul', 'tgl_mulai', 'tgl_selesai'];

    protected $casts = [
        'jenis' => JenisPengajuan::class,
        'status' => PengajuanStatus::class,
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
        'batas_revisi' => 'date',
        'diajukan_at' => 'datetime',
        'diverifikasi_at' => 'datetime',
        'diputuskan_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::created(function (Pengajuan $p) {
            $p->forceFill([
                'nomor' => sprintf('%s/%s/%05d', config('pengajuan.prefix_nomor.pengajuan'), now()->year, $p->id),
            ])->saveQuietly();
        });
    }

    /** Pembatasan data per peran (RBAC level baris). */
    public function scopeUntukUser(Builder $q, User $user): Builder
    {
        if ($user->hasAnyRole(['admin', 'super_admin', 'keuangan'])) {
            return $q;
        }
        if ($user->hasRole('instansi') && $user->instansiId()) {
            return $q->where('instansi_id', $user->instansiId());
        }

        return $q->whereRaw('1 = 0');
    }

    public function instansi(): BelongsTo
    {
        return $this->belongsTo(Instansi::class, 'instansi_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function dokumen(): HasMany
    {
        return $this->hasMany(PengajuanDokumen::class, 'pengajuan_id');
    }

    public function dokumenAktif(): HasMany
    {
        return $this->dokumen()->where('aktif', true);
    }

    public function peserta(): BelongsToMany
    {
        return $this->belongsToMany(Peserta::class, 'pengajuan_peserta', 'pengajuan_id', 'peserta_id')
            ->withPivot(['status', 'catatan', 'diverifikasi_oleh'])
            ->withTimestamps();
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(PengajuanRiwayat::class, 'pengajuan_id')->orderBy('id');
    }

    public function adendum(): HasMany
    {
        return $this->hasMany(Adendum::class, 'pengajuan_id');
    }

    public function tagihan(): HasOne
    {
        return $this->hasOne(Tagihan::class, 'pengajuan_id');
    }

    /** Syarat lanjut ke penjadwalan: pengajuan disetujui + bukti bayar dinyatakan valid Admin. */
    public function pembayaranValid(): bool
    {
        return $this->tagihan?->status === StatusTagihan::Valid;
    }

    /** Potret data untuk riwayat versi. */
    public function snapshot(): array
    {
        return [
            'judul' => $this->judul,
            'jenis' => $this->jenis->value,
            'tgl_mulai' => $this->tgl_mulai?->toDateString(),
            'tgl_selesai' => $this->tgl_selesai?->toDateString(),
            'status' => $this->status->value,
            'dokumen_aktif' => $this->dokumenAktif()->pluck('id')->all(),
            'peserta' => $this->peserta()->pluck('peserta.id')->all(),
        ];
    }
}
