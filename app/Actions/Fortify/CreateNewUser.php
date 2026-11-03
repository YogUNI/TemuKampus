<?php

namespace App\Actions\Fortify;

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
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
     * Dua pintu masuk (V2.6):
     * - `peran=peserta` (default): form peserta seperti sebelumnya.
     * - `peran=penyelenggara`: form pendek identitas organisasi; akun tetap
     *   milik orang, dan pengajuan organisasi baru langsung dibuat `pending`
     *   dalam transaksi yang sama — tetap menunggu persetujuan Superadmin (BR-17).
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

        if (isset($input['organization_name']) && is_string($input['organization_name'])) {
            $input['organization_name'] = trim($input['organization_name']);
        }

        if (isset($input['reason']) && is_string($input['reason'])) {
            $input['reason'] = trim($input['reason']);
        }

        if (isset($input['phone']) && is_string($input['phone'])) {
            $input['phone'] = trim($input['phone']);
        }

        $peran = (string) ($input['peran'] ?? 'peserta');
        $isOrganizer = $peran === 'penyelenggara';

        // Pintu penyelenggara: NIM opsional → akun UMB bila diisi, selain itu
        // akun perwakilan organisasi (tidak menuntut NIM).
        $hasNim = isset($input['nim']) && is_string($input['nim']) && trim($input['nim']) !== '';

        $accountType = $isOrganizer
            ? ($hasNim ? AccountType::Umb->value : AccountType::Organisasi->value)
            : (string) ($input['account_type'] ?? '');

        $organizationType = (string) ($input['organization_type'] ?? '');

        $rules = [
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

        $nimRules = [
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
        ];

        if ($isOrganizer) {
            $rules['organization_name'] = [
                'required',
                'string',
                'min:3',
                'max:150',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    $name = mb_strtolower(trim((string) $value));

                    $takenByOrganization = Organization::query()
                        ->whereRaw('LOWER(name) = ?', [$name])
                        ->exists();

                    $takenByPending = OrganizerApplication::query()
                        ->where('status', ApplicationStatus::Pending->value)
                        ->whereRaw('LOWER(proposed_org_name) = ?', [$name])
                        ->exists();

                    if ($takenByOrganization || $takenByPending) {
                        $fail('Organisasi dengan nama ini sudah terdaftar atau sedang ditinjau. Masuk lalu ajukan lewat halaman pengajuan untuk bergabung.');
                    }
                },
            ];

            $rules['organization_type'] = [
                'required',
                Rule::enum(OrganizationType::class),
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value === OrganizationType::Kampus->value) {
                        $fail('Organisasi tingkat kampus hanya dibuat oleh admin.');
                    }
                },
            ];

            $rules['faculty_id'] = [
                Rule::requiredIf(in_array($organizationType, [OrganizationType::Hima->value, OrganizationType::BemFakultas->value], true)),
                'nullable',
                'integer',
                Rule::exists('faculties', 'id'),
            ];

            $rules['study_program_id'] = [
                'nullable',
                'integer',
                Rule::exists('study_programs', 'id'),
            ];

            $rules['reason'] = ['nullable', 'string', 'min:20', 'max:1000'];
            $rules['nim'] = array_merge(['nullable'], $nimRules, [Rule::unique(User::class, 'nim')]);
        } else {
            $rules['account_type'] = [
                'required',
                Rule::in([AccountType::Umb->value, AccountType::External->value]),
            ];

            if ($accountType === AccountType::Umb->value) {
                $rules['nim'] = array_merge(['required'], $nimRules, [Rule::unique(User::class, 'nim')]);
            } elseif ($accountType === AccountType::External->value) {
                $rules['institution_name'] = ['required', 'string', 'min:2', 'max:150'];
            }
        }

        $messages = [
            'account_type.required' => 'Pilih jenis akun.',
            'account_type.in' => 'Pilih jenis akun.',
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
            'organization_name.required' => 'Nama organisasi wajib diisi (3–150 karakter).',
            'organization_name.min' => 'Nama organisasi wajib diisi (3–150 karakter).',
            'organization_name.max' => 'Nama organisasi wajib diisi (3–150 karakter).',
            'organization_type.required' => 'Pilih jenis organisasi.',
            'organization_type.Enum' => 'Pilih jenis organisasi.',
            'faculty_id.required' => 'Pilih fakultas untuk organisasi ini.',
            'faculty_id.exists' => 'Fakultas tidak dikenali.',
            'reason.min' => 'Alasan minimal 20 karakter.',
            'reason.max' => 'Alasan maksimal 1000 karakter.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
            'password.letters' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'password.numbers' => 'Password minimal 8 karakter dengan huruf dan angka.',
            'terms.accepted' => 'Setujui syarat dan kebijakan privasi untuk lanjut.',
        ];

        Validator::make($input, $rules, $messages)->validate();

        $accountTypeEnum = AccountType::from($accountType);

        try {
            return DB::transaction(function () use ($input, $accountTypeEnum, $isOrganizer, $organizationType): User {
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
                    $userData['institution_name'] = $isOrganizer
                        ? (string) $input['organization_name']
                        : (string) $input['institution_name'];
                }

                $user->forceFill($userData);
                $user->save();

                if ($isOrganizer) {
                    $this->createPendingApplication($user, $input, $organizationType);
                }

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

    /**
     * Buat pengajuan organisasi baru berstatus `pending` dalam transaksi yang
     * sama dengan pembuatan akun, supaya pintu penyelenggara tidak perlu
     * langkah tambahan. Superadmin tetap meninjau sebelum organisasi dibuat.
     *
     * @param  array<string, mixed>  $input
     */
    private function createPendingApplication(User $user, array $input, string $organizationType): void
    {
        $reason = trim((string) ($input['reason'] ?? ''));

        if ($reason === '') {
            $reason = 'Pendaftaran organisasi baru melalui formulir penyelenggara.';
        }

        $facultyId = isset($input['faculty_id']) && $input['faculty_id'] !== '' ? (int) $input['faculty_id'] : null;

        if ($facultyId !== null) {
            $faculty = Faculty::find($facultyId);

            if ($faculty !== null) {
                // Nama fakultas sudah diawali "Fakultas ...", jadi jangan ditambah lagi.
                $reason .= "\n\nNaungan: {$faculty->name}";
            }
        }

        $application = new OrganizerApplication([
            'user_id' => $user->id,
            'organization_id' => null,
            'proposed_org_name' => (string) $input['organization_name'],
            'proposed_org_type' => OrganizationType::from($organizationType),
            'reason' => $reason,
        ]);

        $application->forceFill(['status' => ApplicationStatus::Pending])->save();
    }
}
