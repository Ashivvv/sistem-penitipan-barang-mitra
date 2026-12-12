<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransaksiPenjualan;
use App\Services\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransaksiPenjualanController extends Controller
{
    public function __construct(private readonly PenjualanService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = TransaksiPenjualan::untuk($request->user())
            ->with(['barangTitipan.mitra', 'periodePerhitungan', 'pencatat'])
            ->latest('tanggal_transaksi')
            ->latest('id')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaksi = TransaksiPenjualan::untuk($request->user())
            ->with(['barangTitipan.mitra', 'periodePerhitungan', 'pencatat'])
            ->findOrFail($id);

        return response()->json(['data' => $transaksi]);
    }

    public function store(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'barang_titipan_id' => ['required', 'integer', 'exists:barang_titipan,id'],
            'jumlah_terjual' => ['required', 'integer', 'min:1'],
            'tanggal_transaksi' => ['required', 'date'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $transaksi = $this->service->catat($request->user(), $valid);

        return response()->json([
            'message' => 'Transaksi penjualan berhasil dicatat.',
            'data' => $transaksi->load(['barangTitipan.mitra', 'pencatat']),
        ], 201);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->service->batalkan($request->user(), $id);

        return response()->json([
            'message' => 'Transaksi penjualan berhasil dibatalkan dan stok dikembalikan.',
        ]);
    }
}