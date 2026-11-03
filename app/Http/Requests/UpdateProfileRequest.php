<?php

namespace App\Http\Requests;

use App\Enums\AccountType;
use App\Support\Phone;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProfileRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Sanitasi input sebelum divalidasi.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('name') && is_string($this->name)) {
            $this->merge(['name' => trim($this->name)]);
        }

        if ($this->has('phone') && is_string($this->phone)) {
            $this->merge(['phone' => trim($this->phone)]);
        }

        if ($this->has('institution_name') && is_string($this->institution_name)) {
            $this->merge(['institution_name' => trim($this->institution_name)]);
        }
    }

    /**
     * Aturan validasi profil (docs/05-FEATURE-SPECS-A.md §F-05).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();
        $isExternal = in_array($user?->account_type, [AccountType::External, AccountType::Organisasi], true);

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                'regex:/^[\pL\s.\'-]+$/u',
            ],
            'phone' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && $value !== '' && ! Phone::isValid($value)) {
                        $fail('Nomor WhatsApp tidak valid.');
                    }
                },
            ],
            'institution_name' => [
                $isExternal ? 'required' : 'nullable',
                'string',
                'min:3',
                'max:150',
            ],
        ];
    }

    /**
     * Pesan validasi Bahasa Indonesia ramah.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'name.regex' => 'Nama hanya boleh memuat huruf, spasi, titik, koma, dan tanda petik.',
            'institution_name.required' => 'Asal institusi wajib diisi.',
            'institution_name.min' => 'Asal institusi minimal 3 karakter.',
            'institution_name.max' => 'Asal institusi maksimal 150 karakter.',
        ];
    }
}
