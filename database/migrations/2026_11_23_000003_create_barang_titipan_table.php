<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barang_titipan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitra_id')->constrained('mitra')->restrictOnDelete();
            $table->string('kode_titipan')->unique();
            $table->string('nama_barang');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('tarif_komisi', 5, 2);
            $table->unsignedInteger('jumlah_titip');
            $table->unsignedInteger('stok_tersedia');
            $table->unsignedInteger('jumlah_retur')->default(0);
            $table->date('tanggal_titip');
            $table->enum('status', ['aktif', 'selesai', 'ditarik'])->default('aktif');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barang_titipan');
    }
};