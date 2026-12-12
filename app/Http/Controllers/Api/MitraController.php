<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Mitra;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MitraController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $data = Mitra::untuk($request->user())->latest()->get();
        return response()->json(['data' => $data]);
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $mitra = Mitra::untuk($request->user())->findOrFail($id);
        return response()->json(['data' => $mitra]);
    }

    public function store(Request $request): JsonResponse
    {
        $valid = $request->validate([
            'kode_mitra' => ['nullable', 'string', 'max:20', 'unique:mitra,kode_mitra'],
            'nama_mitra' => ['required', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'tarif_komisi_default' => ['required', 'numeric', 'min:0', 'max:100'],
            'status' => ['nullable', Rule::in([Mitra::STATUS_AKTIF, Mitra::STATUS_NONAKTIF])],
        ]);

        $urutan = (Mitra::max('id') ?? 0) + 1;
        $valid['kode_mitra'] = $valid['kode_mitra'] ?? ('MTR-' . str_pad((string) $urutan, 3, '0', STR_PAD_LEFT));
        $valid['status'] = $valid['status'] ?? Mitra::STATUS_AKTIF;

        $mitra = Mitra::create($valid);

        return response()->json([
            'message' => 'Data mitra berhasil ditambahkan.',
            'data' => $mitra,
        ], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $mitra = Mitra::findOrFail($id);

        $valid = $request->validate([
            'nama_mitra' => ['sometimes', 'required', 'string', 'max:120'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'telepon' => ['nullable', 'string', 'max:30'],
            'tarif_komisi_default' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100'],
            'status' => ['sometimes', 'required', Rule::in([Mitra::STATUS_AKTIF, Mitra::STATUS_NONAKTIF])],
        ]);

        $mitra->update($valid);

        return response()->json([
            'message' => 'Data mitra berhasil diperbarui.',
            'data' => $mitra,
        ]);
    }
}