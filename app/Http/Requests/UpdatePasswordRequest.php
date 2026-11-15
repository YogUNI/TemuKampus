<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class UpdatePasswordRequest extends FormRequest
{
    /**
     * Tentukan otorisasi permintaan.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Aturan validasi pembaruan password (docs/05-FEATURE-SPECS-A.md §F-05).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $user = $this->user();

        return [
            // Dicek langsung (bukan `current_password:web`) agar request yang
            // sama bisa dipakai halaman web dan API token Sanctum.
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! is_string($value) || ! $user || ! \Illuminate\Support\Facades\Hash::check($value, (string) $user->password)) {
                        $fail('Password saat ini yang kamu masukkan salah.');
                    }
                },
            ],
            'password' => [
                'required',
                'string',
                Password::min(8)->letters()->numbers(),
                'confirmed',
                'different:current_password',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (is_string($value) && $user && strtolower(trim($value)) === strtolower(trim($user->email))) {
                        $fail('Password tidak boleh sama dengan email.');
                    }
                },
            ],
            'password_confirmation' => ['required', 'string'],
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
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini yang kamu masukkan salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ];
    }
}
