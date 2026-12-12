<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReturBarangRequest;
use App\Http\Requests\SimpanBarangTitipanRequest;
use App\Models\BarangTitipan;
use App\Services\BarangTitipanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BarangTitipanController extends Controller
{
    public function __construct(private BarangTitipanService $service)
    {
    }

    public function index(Request $request)
    {
        return BarangTitipan::untuk($request->user())
            ->with('mitra:id,kode_mitra,nama_mitra')
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('mitra_id'), fn ($q) => $q->where('mitra_id', $request->mitra_id))
            ->orderByDesc('tanggal_titip')->orderByDesc('id')
            ->paginate(15)->withQueryString();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => BarangTitipan::untuk($request->user())->with('mitra:id,kode_mitra,nama_mitra')->findOrFail($id),
        ]);
    }

    public function store(SimpanBarangTitipanRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->service->titipkan($request->user(), $request->validated())], 201);
    }

    public function retur(ReturBarangRequest $request, int $id): JsonResponse
    {
        return response()->json([
            'data' => $this->service->retur($request->user(), $id, (int) $request->validated('jumlah_retur')),
        ]);
    }
}