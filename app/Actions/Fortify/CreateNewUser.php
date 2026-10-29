<?php

namespace App\Actions\Fortify;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use App\Support\Nim;
use App\Support\Phone;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules;

    /**
     * Validate and create a newly registered user (docs/05-FEATURE-SPECS-A.md §F-01).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        // Pra-proses sanitasi input (F-01, E-02, E-04)
        if (isset($input['email']) && is_string($input['email'])) {
            $input['email'] = Str::lower(trim($input['email']));
        }

        if (isset($input['name']) && is_string($input['name'])) {
            $input['name'] = trim($input['name']);
        }

        if (isset($input['nim']) && is_string($input['nim'])) {
            $input['nim'] = Nim::sanitize($input['nim']);
        }

        if (isset($input['institution_name']) && is_string($input['institution_name'])) {
            $input['institution_name'] = trim($input['institution_name']);
        }

        if (isset($input['phone']) && is_string($input['phone'])) {
            $input['phone'] = trim($input['phone']);
        }

        $accountType = $input['account_type'] ?? null;

        $rules = [
            'account_type' => ['required', Rule::enum(AccountType::class)],
            'name' => [
                'required',
                'string',
                'min:2',
                'max:120',
                'regex:/^[\pL\s.\'-]+$/u',
            ],
            'email' => [
                'required',
                'string',
                'email',
                'max:191',
                Rule::unique(User::class, 'email'),
            ],
            'password' => [
                'required',
                'string',
                Password::min(8)->letters()->numbers(),
                'confirmed',
                function (string $attribute, mixed $value, \Closure $fail) use ($input): void {
                    if (is_string($value) && ! empty($input['email']) && is_string($input['email']) && strtolower(trim($value)) === strtolower(trim($input['email']))) {
                        $fail('Password tidak boleh sama dengan email.');
                    }
                },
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
            'terms' => ['accepted'],
        ];

        if ($accountType === AccountType::Umb->value) {
            $rules['nim'] = [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! is_string($value)) {
                        $fail('NIM harus 11 digit angka.');

                        return;
                    }

                    $parsed = Nim::tryParse($value);
                    if ($parsed === null) {
                        $clean = Nim::sanitize($value);
                        if (preg_match('/^\d{11}$/', $clean)) {
                            $year = 2000 + (int) substr($clean, 3, 2);
                            if ($year > (int) now()->year) {
                                $fail('Angkatan tidak boleh melebihi tahun ini.');

                                return;
                            }
                        }

                        $fail('NIM harus 11 digit angka.');

                        return;
                    }
                },
                Rule::unique(User::class, 'nim'),
            ];
        } elseif ($accountType === AccountType::External->value) {
            $rules['institution_name'] = ['required', 'string', 'min:2', 'max:150'];
        }

        $messages = [
            'account_type.required' => 'Pilih jenis akun.',
            'account_type.Illuminate\Validation\Rules\Enum' => 'Pilih jenis akun.',
            'name.required' => 'Nama 2–120 karakter, tanpa angka.',
            'name.min' => 'Nama 2–120 karakter, tanpa angka.',
            'name.max' => 'Nama 2–120 karakter, tanpa angka.',
            'name.regex' => 'Nama 2–120 karakter, tanpa angka.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Email harus berupa alamat email yang valid.',
            'email.max' => 'Email maksimal 191 karakter.',
            'email.unique' => 'Email sudah terdaftar. Masuk atau atur ulang password.',
            'nim.required' => 'NIM harus 11 digit angka.',
            'nim.unique' => 'NIM ini sudah dipakai akun lain. Bukan kamu yang mendaftar? Hubungi admin lewat halaman Bantuan.',
            'institution_name.required' => 'Tulis asal institusimu.',
            'institution_name.min' => 'Asal institusi minimal 2 karakter.',
            'institution_name.max' => 'Asal institusi maksimal 150 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.letters' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'password.numbers' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'terms.accepted' => 'Setujui syarat dan kebijakan privasi untuk lanjut.',
        ];

        Validator::make($input, $rules, $messages)->validate();

        $accountTypeEnum = AccountType::from((string) $accountType);

        try {
            return DB::transaction(function () use ($input, $accountTypeEnum): User {
                $user = new User;

                $userData = [
                    'name' => (string) $input['name'],
                    'email' => (string) $input['email'],
                    'password' => Hash::make((string) $input['password']),
                    'account_type' => $accountTypeEnum,
                    'role' => Role::User,
                    'status' => UserStatus::Active,
                    'terms_accepted_at' => now(),
                    'phone' => Phone::normalize(isset($input['phone']) && is_string($input['phone']) ? $input['phone'] : null),
                ];

                if ($accountTypeEnum === AccountType::Umb) {
                    $nim = Nim::parse((string) $input['nim']);
                    $userData['nim'] = $nim->value;
                    $userData['cohort_year'] = $nim->cohortYear;
                    $userData['study_program_id'] = $nim->studyProgram()?->id;
                    $userData['institution_name'] = null;
                } else {
                    $userData['nim'] = null;
                    $userData['cohort_year'] = null;
                    $userData['study_program_id'] = null;
                    $userData['institution_name'] = (string) $input['institution_name'];
                }

                $user->forceFill($userData);
                $user->save();

                return $user;
            });
        } catch (QueryException $e) {
            $message = $e->getMessage();

            if (str_contains($message, 'users_nim_unique') || str_contains($message, 'users.nim')) {
                throw ValidationException::withMessages([
                    'nim' => ['NIM ini sudah dipakai akun lain. Bukan kamu yang mendaftar? Hubungi admin lewat halaman Bantuan.'],
                ]);
            }

            if (str_contains($message, 'users_email_unique') || str_contains($message, 'users.email')) {
                throw ValidationException::withMessages([
                    'email' => ['Email sudah terdaftar. Masuk atau atur ulang password.'],
                ]);
            }

            throw $e;
        }
    }
}
