<?php

namespace App\Http\Requests\Panitia;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi penolakan pendaftaran oleh panitia (Step 9.4, F-26, BR-11).
 */
class RejectRegistrationRequest extends FormRequest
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
            'review_note.required' => 'Alasan penolakan wajib diisi.',
            'review_note.min' => 'Alasan penolakan minimal 10 karakter.',
            'review_note.max' => 'Alasan penolakan maksimal 500 karakter.',
        ];
    }
}

