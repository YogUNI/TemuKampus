<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi rilis NIM dari akun pengguna oleh Superadmin (F-31, BR-30).
 */
class ReleaseNimRequest extends FormRequest
{
    /**
     * Otorisasi dijalankan via controller / policy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'Alasan pelepasan/rilis NIM wajib diisi.',
            'reason.min' => 'Alasan pelepasan NIM minimal 10 karakter.',
            'reason.max' => 'Alasan pelepasan NIM maksimal 500 karakter.',
        ];
    }
}
