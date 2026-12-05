<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CatatPenjualanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'barang_titipan_id' => ['required', 'integer', 'exists:barang_titipan,id'],
            'jumlah_terjual'    => ['required', 'integer', 'min:1'],
            'tanggal_transaksi' => ['required', 'date', 'before_or_equal:today'],
            'catatan'           => ['nullable', 'string', 'max:255'],
        ];
    }
}