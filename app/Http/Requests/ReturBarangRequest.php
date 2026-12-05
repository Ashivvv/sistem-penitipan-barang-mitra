<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReturBarangRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // otorisasi peran ditangani middleware 'peran' dan Service
    }

    public function rules(): array
    {
        return [
            'jumlah_retur' => ['required', 'integer', 'min:1'],
        ];
    }
}