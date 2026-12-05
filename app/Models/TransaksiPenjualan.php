<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiPenjualan extends Model
{
    protected $table = 'transaksi_penjualan';

    protected $fillable = [
        'barang_titipan_id',
        'periode_perhitungan_id', // nullable: null = belum masuk rekap periode
        'dicatat_oleh',
        'jumlah_terjual',
        'harga_satuan',
        'tarif_komisi_snapshot',
        'subtotal',
        'tanggal_transaksi',
        'catatan',
    ];

    protected $casts = [
        'jumlah_terjual'        => 'integer',
        'harga_satuan'          => 'decimal:2',
        'tarif_komisi_snapshot' => 'decimal:2',
        'subtotal'              => 'decimal:2',
        'tanggal_transaksi'     => 'date',
    ];

    public function barangTitipan(): BelongsTo
    {
        return $this->belongsTo(BarangTitipan::class, 'barang_titipan_id');
    }

    public function periodePerhitungan(): BelongsTo
    {
        return $this->belongsTo(PeriodePerhitungan::class, 'periode_perhitungan_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(Pengguna::class, 'dicatat_oleh');
    }

    /** Komisi mitra untuk transaksi ini, dihitung dari snapshot tarif. */
    public function getKomisiAttribute(): float
    {
        return round((float) $this->subtotal * (float) $this->tarif_komisi_snapshot / 100, 2);
    }

    /** Akun mitra hanya melihat data milik mitra_id-nya; admin & pemilik melihat semua. */
    public function scopeUntuk(Builder $q, Pengguna $u): Builder
    {
        return $u->adalahMitra() ? $q->whereHas('barangTitipan', fn ($b) => $b->where('mitra_id', $u->mitra_id ?? 0)) : $q;
    }
}