<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SimpanMitraRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'kode_mitra'           => ['required', 'string', 'max:30', Rule::unique('mitra', 'kode_mitra')->ignore($this->route('id'))],
            'nama_mitra'           => ['required', 'string', 'max:150'],
            'alamat'               => ['nullable', 'string', 'max:255'],
            'telepon'              => ['nullable', 'string', 'max:30'],
            'tarif_komisi_default' => ['required', 'numeric', 'between:0,100'],
            'status'               => ['required', 'in:aktif,nonaktif'],
        ];
    }
}