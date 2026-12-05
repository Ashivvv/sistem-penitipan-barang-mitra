<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Mitra extends Model
{
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_NONAKTIF = 'nonaktif';

    protected $table = 'mitra';

    protected $fillable = [
        'kode_mitra',
        'nama_mitra',
        'alamat',
        'telepon',
        'tarif_komisi_default', // persen, mis. 15.00 = 15%
        'status',
    ];

    protected $casts = [
        'tarif_komisi_default' => 'decimal:2',
    ];

    public function pengguna(): HasMany
    {
        return $this->hasMany(Pengguna::class, 'mitra_id');
    }

    public function barangTitipan(): HasMany
    {
        return $this->hasMany(BarangTitipan::class, 'mitra_id');
    }

    public function periodePerhitungan(): HasMany
    {
        return $this->hasMany(PeriodePerhitungan::class, 'mitra_id');
    }

    public function transaksiPenjualan(): HasManyThrough
    {
        return $this->hasManyThrough(
            TransaksiPenjualan::class,
            BarangTitipan::class,
            'mitra_id',            // FK di barang_titipan
            'barang_titipan_id',   // FK di transaksi_penjualan
        );
    }

    /** Akun mitra hanya melihat data milik mitra_id-nya; admin & pemilik melihat semua. */
    public function scopeUntuk(Builder $q, Pengguna $u): Builder
    {
        return $u->adalahMitra() ? $q->where('id', $u->mitra_id ?? 0) : $q;
    }
}