<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/**
 * Dilempar service saat aturan bisnis dilanggar.
 * Otomatis dirender sebagai JSON (422, atau 403 untuk pelanggaran peran).
 */
class AturanBisnisException extends RuntimeException
{
    public function __construct(string $pesan, private int $statusHttp = 422)
    {
        parent::__construct($pesan);
    }

    public static function tidakBerwenang(string $pesan = 'Anda tidak berwenang melakukan aksi ini.'): self
    {
        return new self($pesan, 403);
    }

    public function render($request): JsonResponse
    {
        return response()->json(['pesan' => $this->getMessage()], $this->statusHttp);
    }
}