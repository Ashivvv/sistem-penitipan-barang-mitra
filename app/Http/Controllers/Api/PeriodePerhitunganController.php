<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PeriodePerhitungan;
use App\Services\PeriodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodePerhitunganController extends Controller
{
    public function __construct(private readonly PeriodeService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = PeriodePerhitungan::untuk($request->user())
            ->with(['mitra', 'pembayaran'])
            ->latest('tanggal_mulai')
            ->get();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $periode = PeriodePerhitungan::untuk($request->user())
            ->with(['mitra', 'transaksiPenjualan.barangTitipan', 'pembayaran.pencatat'])
            ->findOrFail($id);

        return response()->json(['data' => $periode]);
    }

    public function store(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'mitra_id' => ['required', 'integer', 'exists:mitra,id'],
            'kode_periode' => ['nullable', 'string', 'max:30', 'unique:periode_perhitungan,kode_periode'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ]);

        $periode = $this->service->buat($request->user(), $valid);

        return response()->json([
            'message' => 'Periode perhitungan draf berhasil dibuat.',
            'data' => $periode->load('mitra'),
        ], 201);
    }

    public function hitungUlang(Request $request, int $id): JsonResponse
    {
        $periode = $this->service->hitungUlang($request->user(), $id);

        return response()->json([
            'message' => 'Periode perhitungan berhasil dihitung ulang.',
            'data' => $periode->load('mitra'),
        ]);
    }

    public function finalkan(Request $request, int $id): JsonResponse
    {
        $periode = $this->service->finalkan($request->user(), $id);

        return response()->json([
            'message' => 'Periode perhitungan berhasil difinalkan dan dikunci.',
            'data' => $periode->load('mitra'),
        ]);
    }
}