<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BarangTitipan extends Model
{
    public const STATUS_AKTIF = 'aktif';
    public const STATUS_SELESAI = 'selesai';
    public const STATUS_DITARIK = 'ditarik';

    protected $table = 'barang_titipan';

    protected $fillable = [
        'mitra_id',
        'kode_titipan',
        'nama_barang',
        'harga_satuan',
        'tarif_komisi', // persen; diisi dari tarif default mitra, dapat ditentukan lain saat penitipan
        'jumlah_titip',
        'stok_tersedia',
        'jumlah_retur',
        'tanggal_titip',
        'status',
    ];

    protected $casts = [
        'tanggal_titip' => 'date',
        'jumlah_titip'  => 'integer',
        'stok_tersedia' => 'integer',
        'jumlah_retur'  => 'integer',
        'harga_satuan'  => 'decimal:2',
        'tarif_komisi'  => 'decimal:2',
    ];

    public function mitra(): BelongsTo
    {
        return $this->belongsTo(Mitra::class, 'mitra_id');
    }

    public function transaksiPenjualan(): HasMany
    {
        return $this->hasMany(TransaksiPenjualan::class, 'barang_titipan_id');
    }

    /** Akun mitra hanya melihat data milik mitra_id-nya; admin & pemilik melihat semua. */
    public function scopeUntuk(Builder $q, Pengguna $u): Builder
    {
        return $u->adalahMitra() ? $q->where('mitra_id', $u->mitra_id ?? 0) : $q;
    }
}