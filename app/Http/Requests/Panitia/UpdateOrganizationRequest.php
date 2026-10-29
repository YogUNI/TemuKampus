<?php

namespace App\Http\Requests\Panitia;

use App\Models\Organization;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrganizationRequest extends FormRequest
{
    /**
     * Tentukan apakah pengguna berwenang membuat request ini (F-09).
     */
    public function authorize(): bool
    {
        $organization = $this->route('organization');

        if (! $organization instanceof Organization) {
            return false;
        }

        return $this->user()?->can('update', $organization) ?? false;
    }

    /**
     * Bersihkan input sebelum validasi (misal menghapus leading '@' dari handle Instagram).
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('instagram') && is_string($this->instagram)) {
            $trimmed = trim($this->instagram);
            $this->merge([
                'instagram' => $trimmed !== '' ? ltrim($trimmed, '@') : null,
            ]);
        }
    }

    /**
     * Aturan validasi pembaruan profil organisasi (F-09).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Organization $organization */
        $organization = $this->route('organization');

        return [
            'name' => [
                'required',
                'string',
                'min:3',
                'max:150',
                Rule::unique('organizations', 'name')->ignore($organization->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'instagram' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[A-Za-z0-9._]{1,30}$/',
            ],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpeg,png,webp',
                'max:1024',
                'dimensions:min_width=256,min_height=256',
            ],
        ];
    }

    /**
     * Pesan kustom validasi dalam Bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama organisasi wajib diisi.',
            'name.min' => 'Nama organisasi minimal 3 karakter.',
            'name.max' => 'Nama organisasi maksimal 150 karakter.',
            'name.unique' => 'Nama organisasi sudah digunakan oleh organisasi lain.',
            'description.max' => 'Deskripsi organisasi maksimal 1.000 karakter.',
            'instagram.regex' => 'Format akun Instagram tidak valid (gunakan huruf, angka, titik, atau garis bawah tanpa tanda @).',
            'contact_email.email' => 'Format email kontak tidak valid.',
            'logo.image' => 'Berkas logo harus berupa gambar.',
            'logo.mimes' => 'Format berkas logo harus berupa JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran berkas logo maksimal 1 MB (1.024 KB).',
            'logo.dimensions' => 'Dimensi logo minimal 256x256 piksel.',
        ];
    }
}
