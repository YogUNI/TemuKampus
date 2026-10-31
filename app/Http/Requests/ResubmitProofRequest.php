<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResubmitProofRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna diotorisasi untuk mengajukan request ini.
     * Otorisasi kepemilikan dan hak aksi ditangani oleh Controller & Policy `resubmit`.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Aturan validasi pengunggahan ulang bukti bayar (F-23, F-19).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_proof' => [
                'required',
                'file',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:4096', // 4 MB (ProofStorage::MAX_KB)
            ],
        ];
    }

    /**
     * Pesan kustom validasi dari kamus teks bahasa Indonesia (docs/07-MESSAGES-AND-EMAILS.md §2).
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'payment_proof.required' => __('registration.errors.PROOF_REQUIRED'),
            'payment_proof.file' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.image' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.mimes' => __('registration.errors.PROOF_INVALID'),
            'payment_proof.max' => __('registration.errors.PROOF_INVALID'),
        ];
    }
}
