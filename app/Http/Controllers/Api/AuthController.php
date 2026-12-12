<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BarangTitipan;
use App\Models\Pengguna;
use App\Models\PeriodePerhitungan;
use App\Models\TransaksiPenjualan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $pengguna = Pengguna::with('mitra')->where('email', $kredensial['email'])->first();

        if (!$pengguna || !Hash::check($kredensial['password'], $pengguna->password)) {
            return response()->json([
                'message' => 'Email atau password tidak sesuai.',
            ], 401);
        }

        $token = $pengguna->createToken('api-token')->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'token' => $token,
            'pengguna' => $pengguna,
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->load('mitra'),
        ]);
    }

    public function ringkasan(Request $request): JsonResponse
    {
        $pengguna = $request->user();

        $barangAktif = BarangTitipan::untuk($pengguna)
            ->where('status', BarangTitipan::STATUS_AKTIF)
            ->count();

        $stokTersedia = (int) BarangTitipan::untuk($pengguna)
            ->where('status', BarangTitipan::STATUS_AKTIF)
            ->sum('stok_tersedia');

        $totalPenjualan = (float) TransaksiPenjualan::untuk($pengguna)->sum('subtotal');

        $periodeBelumLunas = PeriodePerhitungan::untuk($pengguna)
            ->whereIn('status', [PeriodePerhitungan::STATUS_DRAF, PeriodePerhitungan::STATUS_FINAL])
            ->count();

        return response()->json([
            'data' => [
                'barang_titipan_aktif' => $barangAktif,
                'total_stok_tersedia' => $stokTersedia,
                'total_penjualan' => $totalPenjualan,
                'periode_belum_lunas' => $periodeBelumLunas,
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }
}