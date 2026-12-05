<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_perhitungan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mitra_id')->constrained('mitra')->restrictOnDelete();
            $table->string('kode_periode')->unique();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->unsignedInteger('total_terjual')->default(0);
            $table->decimal('penjualan_kotor', 14, 2)->default(0);
            $table->decimal('komisi_mitra', 14, 2)->default(0);
            $table->decimal('hak_pemilik', 14, 2)->default(0);
            $table->decimal('total_terbayar', 14, 2)->default(0);
            $table->enum('status', ['draf', 'final', 'lunas'])->default('draf');
            $table->timestamp('difinalkan_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_perhitungan');
    }
};