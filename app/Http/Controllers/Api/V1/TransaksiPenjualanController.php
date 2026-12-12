<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatatPenjualanRequest;
use App\Models\TransaksiPenjualan;
use App\Services\PenjualanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TransaksiPenjualanController extends Controller
{
    public function __construct(private PenjualanService $service)
    {
    }

    public function index(Request $request)
    {
        return TransaksiPenjualan::untuk($request->user())
            ->with(['barangTitipan:id,mitra_id,kode_titipan,nama_barang', 'pencatat:id,nama'])
            ->when($request->filled('barang_titipan_id'), fn ($q) => $q->where('barang_titipan_id', $request->barang_titipan_id))
            ->when($request->filled('periode_perhitungan_id'), fn ($q) => $q->where('periode_perhitungan_id', $request->periode_perhitungan_id))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal_transaksi', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal_transaksi', '<=', $request->sampai))
            ->orderByDesc('tanggal_transaksi')->orderByDesc('id')
            ->paginate(15)->withQueryString();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => TransaksiPenjualan::untuk($request->user())
                ->with(['barangTitipan:id,mitra_id,kode_titipan,nama_barang', 'pencatat:id,nama'])
                ->findOrFail($id),
        ]);
    }

    public function store(CatatPenjualanRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->service->catat($request->user(), $request->validated())], 201);
    }

    public function destroy(Request $request, int $id): Response
    {
        $this->service->batalkan($request->user(), $id);

        return response()->noContent();
    }
}