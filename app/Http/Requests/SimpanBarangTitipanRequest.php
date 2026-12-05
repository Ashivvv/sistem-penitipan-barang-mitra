<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimpanBarangTitipanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'mitra_id'      => ['required', 'integer', 'exists:mitra,id'],
            'nama_barang'   => ['required', 'string', 'max:150'],
            'harga_satuan'  => ['required', 'numeric', 'min:0.01', 'max:9999999999.99'],
            'tarif_komisi'  => ['nullable', 'numeric', 'between:0,100'],
            'jumlah_titip'  => ['required', 'integer', 'min:1'],
            'tanggal_titip' => ['required', 'date'],
        ];
    }
}