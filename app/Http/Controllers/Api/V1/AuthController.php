<?php

namespace App\Http\Controllers\Api\V1;

use App\Exceptions\AturanBisnisException;
use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Models\Pengguna;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $pengguna = Pengguna::where('email', $request->validated('email'))->first();

        if (! $pengguna || ! Hash::check($request->validated('password'), $pengguna->password)) {
            throw new AturanBisnisException('Email atau password salah.', 401);
        }

        return response()->json([
            'token'    => $pengguna->createToken('api-v1')->plainTextToken,
            'pengguna' => $pengguna->load('mitra'),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['pesan' => 'Logout berhasil.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->load('mitra')]);
    }
}