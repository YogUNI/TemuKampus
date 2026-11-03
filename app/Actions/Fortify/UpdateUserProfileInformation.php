<?php

namespace App\Actions\Fortify;

use App\Enums\AccountType;
use App\Models\User;
use App\Support\Phone;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\UpdatesUserProfileInformation;

class UpdateUserProfileInformation implements UpdatesUserProfileInformation
{
    /**
     * Validate and update the given user's profile information (F-05).
     *
     * @param  array<string, mixed>  $input
     *
     * @throws ValidationException
     */
    public function update(User $user, array $input): void
    {
        $isExternal = in_array($user->account_type, [AccountType::External, AccountType::Organisasi], true);

        $sanitized = [
            'name' => isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '',
            'phone' => isset($input['phone']) && is_string($input['phone']) ? trim($input['phone']) : null,
            'institution_name' => isset($input['institution_name']) && is_string($input['institution_name']) ? trim($input['institution_name']) : null,
        ];

        Validator::make($sanitized, [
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
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'name.max' => 'Nama lengkap maksimal 120 karakter.',
            'name.regex' => 'Nama hanya boleh memuat huruf, spasi, titik, koma, dan tanda petik.',
            'institution_name.required' => 'Asal institusi wajib diisi.',
            'institution_name.min' => 'Asal institusi minimal 3 karakter.',
            'institution_name.max' => 'Asal institusi maksimal 150 karakter.',
        ])->validateWithBag('updateProfileInformation');

        $phone = ! empty($sanitized['phone']) ? Phone::normalize($sanitized['phone']) : null;

        $updates = [
            'name' => $sanitized['name'],
            'phone' => $phone,
        ];

        if ($isExternal) {
            $updates['institution_name'] = $sanitized['institution_name'];
        }

        // Email, NIM, role, status, dll. sengaja TIDAK diubah (read-only di MVP)
        $user->forceFill($updates)->save();
    }
}
