<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('periode_perhitungan_id')->constrained('periode_perhitungan')->restrictOnDelete();
            $table->foreignId('dicatat_oleh')->constrained('pengguna')->restrictOnDelete();
            $table->string('kode_pembayaran')->unique();
            $table->decimal('jumlah_bayar', 14, 2);
            $table->date('tanggal_bayar');
            $table->string('metode_bayar')->nullable();
            $table->string('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran');
    }
};