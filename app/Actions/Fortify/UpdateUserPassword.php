<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserPasswords;

class UpdateUserPassword implements UpdatesUserPasswords
{
    /**
     * Validate and update the user's password (F-05).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        Validator::make($input, [
            // Dicek langsung dengan Hash::check (bukan rule `current_password:web`)
            // supaya aksi yang sama bisa dipakai halaman web **dan** API token
            // Sanctum — guard `web` tidak tersedia pada permintaan API.
            'current_password' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail) use ($user): void {
                    if (! is_string($value) || ! Hash::check($value, (string) $user->password)) {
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
                    if (is_string($value) && strtolower(trim($value)) === strtolower(trim($user->email))) {
                        $fail('Password tidak boleh sama dengan email.');
                    }
                },
            ],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'current_password.current_password' => 'Password saat ini yang kamu masukkan salah.',
            'password.required' => 'Password baru wajib diisi.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ])->validateWithBag('updatePassword');

        $user->forceFill([
            'password' => Hash::make((string) $input['password']),
        ])->save();
    }
}
