<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\CatatPembayaranRequest;
use App\Models\Pembayaran;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PembayaranController extends Controller
{
    public function __construct(private PembayaranService $service)
    {
    }

    public function index(Request $request)
    {
        return Pembayaran::untuk($request->user())
            ->with(['periodePerhitungan:id,mitra_id,kode_periode,status', 'pencatat:id,nama'])
            ->when($request->filled('periode_perhitungan_id'), fn ($q) => $q->where('periode_perhitungan_id', $request->periode_perhitungan_id))
            ->orderByDesc('tanggal_bayar')->orderByDesc('id')
            ->paginate(15)->withQueryString();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => Pembayaran::untuk($request->user())
                ->with(['periodePerhitungan:id,mitra_id,kode_periode,status', 'pencatat:id,nama'])
                ->findOrFail($id),
        ]);
    }

    public function store(CatatPembayaranRequest $request): JsonResponse
    {
        $data = $request->validated();
        $pembayaran = $this->service->catat($request->user(), (int) $data['periode_perhitungan_id'], $data);

        return response()->json(['data' => $pembayaran->load('periodePerhitungan:id,mitra_id,kode_periode,status,total_terbayar,hak_pemilik')], 201);
    }
}