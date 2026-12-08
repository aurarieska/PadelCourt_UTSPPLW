<?php

namespace App\Http\Requests;

use App\Models\Ulasan;
use Illuminate\Foundation\Http\FormRequest;

class UlasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses dijaga middleware role:pelanggan; kepemilikan pesanan dicek di controller
    }

    /**
     * Baris baru dari textarea dikirim browser sebagai "\r\n" (2 karakter), padahal penghitung
     * dan maxlength di form menghitungnya 1 karakter. Disamakan dulu agar batas 100 karakter konsisten.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('teks'))) {
            $this->merge(['teks' => str_replace("\r\n", "\n", $this->input('teks'))]);
        }
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:' . Ulasan::RATING_MIN . ',' . Ulasan::RATING_MAKS],
            'teks' => ['required', 'string', 'max:' . Ulasan::TEKS_MAKS],
            'foto' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:' . Ulasan::FOTO_MAKS_KB],
        ];
    }

    public function messages(): array
    {
        return [
            'rating.required' => 'Pilih jumlah bintang (1 sampai 5).',
            'rating.integer' => 'Rating tidak valid.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'teks.required' => 'Ulasan wajib diisi.',
            'teks.max' => 'Ulasan maksimal 100 karakter.',
            'foto.file' => 'Foto gagal diunggah.',
            'foto.image' => 'Foto harus berupa gambar.',
            'foto.mimes' => 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.',
            'foto.max' => 'Ukuran foto maksimal 2 MB.',
            'foto.uploaded' => 'Foto gagal diunggah. Pastikan ukurannya tidak lebih dari 2 MB.',
        ];
    }
}
