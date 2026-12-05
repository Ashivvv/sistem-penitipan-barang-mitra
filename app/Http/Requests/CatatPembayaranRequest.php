<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatatPembayaranRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'periode_perhitungan_id' => ['required', 'integer', 'exists:periode_perhitungan,id'],
            'jumlah_bayar'           => ['required', 'numeric', 'min:0.01', 'max:99999999999999.99'],
            'tanggal_bayar'          => ['required', 'date', 'before_or_equal:today'],
            'metode_bayar'           => ['nullable', 'string', 'max:50'],
            'catatan'                => ['nullable', 'string', 'max:255'],
        ];
    }
}