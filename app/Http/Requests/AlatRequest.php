<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AlatRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dibatasi middleware role:admin
    }

    // Harga boleh ditulis "45.000"; titiknya dibuang sebelum validasi
    protected function prepareForValidation(): void
    {
        $this->merge(['harga' => preg_replace('/\D/', '', (string) $this->input('harga'))]);
    }

    public function rules(): array
    {
        $rules = [
            'nama_alat' => [
                'required', 'string', 'min:3', 'max:100',
                Rule::unique('alat', 'nama_alat')->ignore($this->route('alat'), 'id_alat'),
            ],
            'harga' => ['required', 'integer', 'min:1', 'max:99999999'],
        ];

        // Stok hanya diisi saat membuat alat (stok awal). Selanjutnya stok berubah lewat transaksi.
        if ($this->isMethod('post')) {
            $rules['stok'] = ['required', 'integer', 'min:0', 'max:100000'];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'nama_alat.required' => 'Nama alat wajib diisi.',
            'nama_alat.min' => 'Nama alat minimal 3 karakter.',
            'nama_alat.unique' => 'Nama alat sudah ada.',
            'harga.required' => 'Harga wajib diisi.',
            'harga.integer' => 'Harga harus berupa angka.',
            'harga.min' => 'Harga harus lebih dari 0.',
            'stok.required' => 'Stok awal wajib diisi.',
            'stok.integer' => 'Stok harus berupa angka.',
            'stok.min' => 'Stok tidak boleh minus.',
        ];
    }
}
