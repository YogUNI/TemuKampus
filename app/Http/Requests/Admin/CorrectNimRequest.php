<?php

namespace App\Http\Requests\Admin;

use App\Models\User;
use App\Support\Nim;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi koreksi NIM pengguna oleh Superadmin (F-31, BR-01..03, BR-23).
 */
class CorrectNimRequest extends FormRequest
{
    /**
     * Otorisasi dijalankan via controller / policy.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var User|null $targetUser */
        $targetUser = $this->route('user');

        return [
            'nim' => [
                'required',
                'string',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        $fail('NIM harus berupa teks 11 digit angka.');

                        return;
                    }

                    $clean = Nim::sanitize($value);
                    if (! preg_match('/^\d{11}$/', $clean)) {
                        $fail('NIM harus tepat 11 digit angka.');

                        return;
                    }

                    $parsed = Nim::tryParse($value);
                    if ($parsed === null) {
                        $year = 2000 + (int) substr($clean, 3, 2);
                        $currentYear = (int) now()->year;
                        if ($year < 2000 || $year > $currentYear) {
                            $fail('Tahun angkatan pada NIM (digit 4-5) tidak valid (rentang 2000-'.$currentYear.').');

                            return;
                        }

                        $fail('Format NIM tidak valid.');
                    }
                },
                Rule::unique(User::class, 'nim')->ignore($targetUser?->id),
            ],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nim.required' => 'NIM baru wajib diisi.',
            'nim.unique' => 'NIM tersebut sudah digunakan oleh akun lain.',
            'reason.required' => 'Alasan koreksi NIM wajib diisi.',
            'reason.min' => 'Alasan koreksi minimal 10 karakter.',
            'reason.max' => 'Alasan koreksi maksimal 500 karakter.',
        ];
    }
}
