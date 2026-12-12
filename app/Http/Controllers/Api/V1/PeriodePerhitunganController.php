<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\BuatPeriodeRequest;
use App\Models\PeriodePerhitungan;
use App\Services\PeriodeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PeriodePerhitunganController extends Controller
{
    public function __construct(private PeriodeService $service)
    {
    }

    public function index(Request $request)
    {
        return PeriodePerhitungan::untuk($request->user())
            ->with('mitra:id,kode_mitra,nama_mitra')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('mitra_id'), fn ($q) => $q->where('mitra_id', $request->mitra_id))
            ->orderByDesc('tanggal_mulai')->orderByDesc('id')
            ->paginate(15)->withQueryString();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => PeriodePerhitungan::untuk($request->user())
                ->with(['mitra:id,kode_mitra,nama_mitra', 'transaksiPenjualan', 'pembayaran'])
                ->findOrFail($id),
        ]);
    }

    public function store(BuatPeriodeRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->service->buat($request->user(), $request->validated())], 201);
    }

    public function hitungUlang(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->service->hitungUlang($request->user(), $id)]);
    }

    public function finalisasi(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => $this->service->finalkan($request->user(), $id)]);
    }
}