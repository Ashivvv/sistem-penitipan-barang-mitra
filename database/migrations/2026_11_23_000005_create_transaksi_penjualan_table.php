<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_penjualan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barang_titipan_id')->constrained('barang_titipan')->restrictOnDelete();
            $table->foreignId('periode_perhitungan_id')->nullable()->constrained('periode_perhitungan')->nullOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->unsignedInteger('jumlah_terjual');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('tarif_komisi_snapshot', 5, 2);
            $table->decimal('subtotal', 14, 2);
            $table->date('tanggal_transaksi');
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_penjualan');
    }
};