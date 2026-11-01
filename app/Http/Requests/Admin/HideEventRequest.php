<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class HideEventRequest extends FormRequest
{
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
            'reason.required' => 'Alasan penyembunyian event wajib diisi.',
            'reason.string' => 'Alasan penyembunyian harus berupa teks.',
            'reason.min' => 'Alasan penyembunyian minimal :min karakter.',
            'reason.max' => 'Alasan penyembunyian maksimal :max karakter.',
        ];
    }
}
