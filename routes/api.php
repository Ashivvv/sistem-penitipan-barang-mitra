<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BarangTitipanController;
use App\Http\Controllers\Api\V1\MitraController;
use App\Http\Controllers\Api\V1\PembayaranController;
use App\Http\Controllers\Api\V1\PeriodePerhitunganController;
use App\Http\Controllers\Api\V1\TransaksiPenjualanController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]+');

Route::prefix('v1')->group(function () {
    // Publik
    Route::post('auth/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

    // Wajib token Sanctum
    Route::middleware('auth:sanctum')->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        // Baca: semua peran. Akun mitra otomatis dibatasi ke mitra_id miliknya (scope `untuk`).
        Route::get('mitra', [MitraController::class, 'index']);
        Route::get('mitra/{id}', [MitraController::class, 'show']);
        Route::get('barang-titipan', [BarangTitipanController::class, 'index']);
        Route::get('barang-titipan/{id}', [BarangTitipanController::class, 'show']);
        Route::get('transaksi-penjualan', [TransaksiPenjualanController::class, 'index']);
        Route::get('transaksi-penjualan/{id}', [TransaksiPenjualanController::class, 'show']);
        Route::get('periode-perhitungan', [PeriodePerhitunganController::class, 'index']);
        Route::get('periode-perhitungan/{id}', [PeriodePerhitunganController::class, 'show']);
        Route::get('pembayaran', [PembayaranController::class, 'index']);
        Route::get('pembayaran/{id}', [PembayaranController::class, 'show']);

        // Operasional: admin
        Route::middleware('peran:admin')->group(function () {
            Route::post('mitra', [MitraController::class, 'store']);
            Route::put('mitra/{id}', [MitraController::class, 'update']);

            Route::post('barang-titipan', [BarangTitipanController::class, 'store']);
            Route::post('barang-titipan/{id}/retur', [BarangTitipanController::class, 'retur']);

            Route::post('transaksi-penjualan', [TransaksiPenjualanController::class, 'store']);
            Route::delete('transaksi-penjualan/{id}', [TransaksiPenjualanController::class, 'destroy']);

            Route::post('periode-perhitungan', [PeriodePerhitunganController::class, 'store']);
            Route::post('periode-perhitungan/{id}/hitung-ulang', [PeriodePerhitunganController::class, 'hitungUlang']);
            Route::post('periode-perhitungan/{id}/finalisasi', [PeriodePerhitunganController::class, 'finalisasi']);
        });

        // Konfirmasi pembayaran: pemilik
        Route::post('pembayaran', [PembayaranController::class, 'store'])->middleware('peran:pemilik');
    });
});