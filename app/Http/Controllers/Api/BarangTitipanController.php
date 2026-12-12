<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BarangTitipan;
use App\Services\BarangTitipanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarangTitipanController extends Controller
{
    public function __construct(private readonly BarangTitipanService $service)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $data = BarangTitipan::untuk($request->user())
            ->with('mitra')
            ->latest()
            ->get();

        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $barang = BarangTitipan::untuk($request->user())
            ->with('mitra')
            ->findOrFail($id);

        return response()->json(['data' => $barang]);
    }

    public function store(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'mitra_id' => ['required', 'integer', 'exists:mitra,id'],
            'kode_titipan' => ['nullable', 'string', 'max:30', 'unique:barang_titipan,kode_titipan'],
            'nama_barang' => ['required', 'string', 'max:150'],
            'harga_satuan' => ['required', 'numeric', 'min:1'],
            'tarif_komisi' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'jumlah_titip' => ['required', 'integer', 'min:1'],
            'tanggal_titip' => ['required', 'date'],
        ]);

        $barang = $this->service->titipkan($request->user(), $valid);

        return response()->json([
            'message' => 'Barang titipan berhasil dicatat.',
            'data' => $barang->load('mitra'),
        ], 201);
    }

    public function retur(Request $request, int $id): JsonResponse
    {
        $valid = $request->validate([
            'jumlah_retur' => ['required', 'integer', 'min:1'],
        ]);

        $barang = $this->service->retur($request->user(), $id, (int) $valid['jumlah_retur']);

        return response()->json([
            'message' => 'Retur sisa barang berhasil dicatat.',
            'data' => $barang->load('mitra'),
        ]);
    }
}
