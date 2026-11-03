<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validasi unggah foto profil (F-05 perluasan): gambar asli (bukan nama
 * file), JPG/PNG/WebP, maksimal 4 MB — sama dengan aturan bukti bayar.
 */
class UpdateAvatarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'avatar' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'max:4096',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'avatar.required' => 'Pilih foto dulu.',
            'avatar.image' => __('profile.avatar.invalid'),
            'avatar.mimes' => __('profile.avatar.invalid'),
            'avatar.max' => __('profile.avatar.too_large'),
        ];
    }
}
