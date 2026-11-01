<?php

namespace App\Http\Requests\Panitia;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi permintaan revisi bukti transfer oleh panitia (Step 9.4, F-26).
 */
class RequestRevisionRequest extends FormRequest
{
    /**
     * Otorisasi diperiksa di Controller via Gate policy 'verify'.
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
            'review_note' => ['required', 'string', 'min:10', 'max:500'],
            'next_registration_id' => ['nullable', 'integer'],
            'return_to' => ['nullable', 'string', 'in:peserta,verifikasi'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'review_note.required' => 'Catatan revisi wajib diisi.',
            'review_note.min' => 'Catatan revisi minimal 10 karakter.',
            'review_note.max' => 'Catatan revisi maksimal 500 karakter.',
        ];
    }
}

