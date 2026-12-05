<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pembayaran extends Model
{
    protected $table = 'pembayaran';

    protected $fillable = [
        'periode_perhitungan_id',
        'dicatat_oleh',
        'kode_pembayaran',
        'jumlah_bayar',
        'tanggal_bayar',
        'metode_bayar',
        'catatan',
    ];

    protected $casts = [
        'jumlah_bayar'  => 'decimal:2',
        'tanggal_bayar' => 'date',
    ];

    public function periodePerhitungan(): BelongsTo
    {
        return $this->belongsTo(PeriodePerhitungan::class, 'periode_perhitungan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }

    /** Akun mitra hanya melihat data milik mitra_id-nya; admin & pemilik melihat semua. */
    public function scopeUntuk(Builder $q, Pengguna $u): Builder
    {
        return $u->adalahMitra() ? $q->whereHas('periodePerhitungan', fn ($b) => $b->where('mitra_id', $u->mitra_id ?? 0)) : $q;
    }
}