<?php

namespace App\Models;

use App\Enums\AkunStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, Notifiable;

    /** Kolom status/aktivasi sengaja TIDAK fillable: hanya diubah lewat service (forceFill). */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'status' => AkunStatus::class,
            'diaktifkan_at' => 'datetime',
            'terakhir_login_at' => 'datetime',
        ];
    }

    public function pegawai(): HasOne
    {
        return $this->hasOne(Pegawai::class, 'user_id');
    }

    public function aktif(): bool
    {
        return $this->status === AkunStatus::Aktif;
    }

    /** Wajib MFA bila salah satu perannya ditandai mfa=true di config/akses.php. */
    public function wajibMfa(): bool
    {
        foreach ($this->getRoleNames() as $peran) {
            if (config("akses.peran.$peran.mfa")) {
                return true;
            }
        }

        return false;
    }

    /** ID instansi dari profil pegawai (untuk peran instansi). */
    public function instansiId(): ?int
    {
        $id = $this->pegawai?->instansi_id;

        return $id === null ? null : (int) $id;
    }
}