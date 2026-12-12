<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function __construct(private readonly PembayaranService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = Pembayaran::untuk($request->user())
            ->with(['periodePerhitungan.mitra', 'pencatat'])
            ->latest('tanggal_bayar')
            ->latest('id')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $pembayaran = Pembayaran::untuk($request->user())
            ->with(['periodePerhitungan.mitra', 'pencatat'])
            ->findOrFail($id);

        return response()->json(['data' => $pembayaran]);
    }

    public function store(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'periode_perhitungan_id' => ['required', 'integer', 'exists:periode_perhitungan,id'],
            'kode_pembayaran' => ['nullable', 'string', 'max:30', 'unique:pembayaran,kode_pembayaran'],
            'jumlah_bayar' => ['required', 'numeric', 'min:1'],
            'tanggal_bayar' => ['required', 'date'],
            'metode_bayar' => ['nullable', 'string', 'max:50'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $pembayaran = $this->service->catat($request->user(), $valid);

        return response()->json([
            'message' => 'Pembayaran berhasil dicatat.',
            'data' => $pembayaran->load(['periodePerhitungan.mitra', 'pencatat']),
        ], 201);
    }
}