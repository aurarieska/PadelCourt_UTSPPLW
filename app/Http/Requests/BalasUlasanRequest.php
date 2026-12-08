<?php

namespace App\Http\Requests;

use App\Models\Ulasan;
use Illuminate\Foundation\Http\FormRequest;

class BalasUlasanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // akses sudah dijaga middleware role:admin di route
    }

    // "\r\n" dari textarea dihitung 1 karakter, sama seperti penghitung di form
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('balasan'))) {
            $this->merge(['balasan' => str_replace("\r\n", "\n", $this->input('balasan'))]);
        }
    }

    public function rules(): array
    {
        return [
            'balasan' => ['required', 'string', 'max:' . Ulasan::BALASAN_MAKS],
        ];
    }

    public function messages(): array
    {
        return [
            'balasan.required' => 'Balasan wajib diisi.',
            'balasan.max' => 'Balasan maksimal 500 karakter.',
        ];
    }
}
