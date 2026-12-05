<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuatPeriodeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'mitra_id'        => ['required', 'integer', 'exists:mitra,id'],
            'tanggal_mulai'   => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }
}