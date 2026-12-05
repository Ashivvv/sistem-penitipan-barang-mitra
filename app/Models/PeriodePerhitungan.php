<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PeriodePerhitungan extends Model
{
    public const STATUS_DRAF = 'draf';
    public const STATUS_FINAL = 'final';
    public const STATUS_LUNAS = 'lunas';

    protected $table = 'periode_perhitungan';

    protected $appends = ['sisa_tagihan'];

    protected $fillable = [
        'mitra_id',
        'kode_periode',
        'tanggal_mulai',
        'tanggal_selesai',
        'total_terjual',
        'penjualan_kotor',
        'komisi_mitra',
        'hak_pemilik',
        'total_terbayar',
        'status',
        'difinalkan_pada',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'total_terjual'   => 'integer',
        'penjualan_kotor' => 'decimal:2',
        'komisi_mitra'    => 'decimal:2',
        'hak_pemilik'     => 'decimal:2',
        'total_terbayar'  => 'decimal:2',
        'difinalkan_pada' => 'datetime',
    ];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function transaksiPenjualan(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'periode_perhitungan_id');
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'periode_perhitungan_id');
    }

    /** Sisa yang masih harus dibayarkan kepada pemilik. */
    public function getSisaTagihanAttribute(): float
    {
        return max(round((float) $this->hak_pemilik - (float) $this->total_terbayar, 2), 0);
    }

    /** Akun mitra hanya melihat data milik mitra_id-nya; admin & pemilik melihat semua. */
    public function scopeUntuk(Builder $q, Pengguna $u): Builder
    {
        return $u->adalahMitra() ? $q->where('mitra_id', $u->mitra_id ?? 0) : $q;
    }
}