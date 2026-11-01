<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penangguhan organisasi oleh Superadmin (Step 10.4).
 */
class SuspendOrganizationRequest extends FormRequest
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
            'reason.required' => 'Alasan penangguhan organisasi wajib diisi.',
            'reason.min' => 'Alasan penangguhan minimal 10 karakter.',
            'reason.max' => 'Alasan penangguhan maksimal 500 karakter.',
        ];
    }
}
