<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SimpanMitraRequest;
use App\Models\Mitra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MitraController extends Controller
{
    public function index(Request $request)
    {
        return Mitra::untuk($request->user())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->orderBy('nama_mitra')
            ->paginate(15)->withQueryString();
    }

    public function show(Request $request, int $id): JsonResponse
    {
        return response()->json(['data' => Mitra::untuk($request->user())->findOrFail($id)]);
    }

    public function store(SimpanMitraRequest $request): JsonResponse
    {
        return response()->json(['data' => Mitra::create($request->validated())->refresh()], 201);
    }

    public function update(SimpanMitraRequest $request, int $id): JsonResponse
    {
        $mitra = Mitra::findOrFail($id);
        $mitra->update($request->validated()); // tarif baru tidak mengubah barang lama (snapshot)

        return response()->json(['data' => $mitra->refresh()]);
    }
}