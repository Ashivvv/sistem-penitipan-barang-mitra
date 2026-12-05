<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class Pengguna extends Authenticatable
{
    use HasApiTokens, Notifiable;

    public const PERAN_ADMIN = 'admin';
    public const PERAN_PEMILIK = 'pemilik';
    public const PERAN_MITRA = 'mitra';

    protected $table = 'pengguna';

    protected $fillable = [
        'nama',
        'email',
        'password',
        'peran',
        'mitra_id',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'password' => 'hashed',
    ];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function transaksiDicatat(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'dicatat_oleh');
    }

    public function pembayaranDicatat(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'dicatat_oleh');
    }

    public function adalahAdmin(): bool
    {
        return $this->peran === self::PERAN_ADMIN;
    }

    public function adalahPemilik(): bool
    {
        return $this->peran === self::PERAN_PEMILIK;
    }

    public function adalahMitra(): bool
    {
        return $this->peran === self::PERAN_MITRA;
    }
}