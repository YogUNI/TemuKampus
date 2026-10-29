<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Factories\Concerns\FillsProtectedColumns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    use FillsProtectedColumns;

    /**
     * Kode program studi UMB yang dikenal (3 digit pertama NIM).
     *
     * @var array<int, string>
     */
    public const STUDY_PROGRAM_CODES = ['411', '412', '413', '414', '415', '416', '417', '418', '419'];

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Urutan NIM unik selama satu proses (kolom `nim` unik).
     */
    protected static int $nimSequence = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'account_type' => AccountType::Umb->value,
            'terms_accepted_at' => now(),
            'phone' => fake()->numerify('08##########'),
        ];
    }

    /**
     * `role` dan `status` dikendalikan server, jadi diisi eksplisit lewat
     * forceFill agar instance hasil factory lengkap tanpa `refresh()`.
     */
    public function configure(): static
    {
        return $this->withProtected([
            'role' => Role::User->value,
            'status' => UserStatus::Active->value,
        ]);
    }

    /**
     * Mahasiswa UMB dengan NIM 11 digit yang formatnya sah
     * (3 digit kode prodi + 2 digit angkatan + 6 digit urut).
     */
    public function umb(?int $cohort = null): static
    {
        $cohort ??= fake()->numberBetween(2021, 2025);

        $program = StudyProgram::query()
            ->whereIn('code', self::STUDY_PROGRAM_CODES)
            ->inRandomOrder()
            ->first(['id', 'code']);

        $fallbackCode = $program?->code ?? fake()->randomElement(self::STUDY_PROGRAM_CODES);

        return $this->state([
            'account_type' => AccountType::Umb->value,
            'cohort_year' => $cohort,
        ])->afterMaking(function (User $user) use ($fallbackCode, $program): void {
            // NIM = kode prodi + angkatan + urut (BR-01..03). `study_program_id`
            // di-forceFill karena kolomnya sengaja tidak fillable; prodi mengikuti
            // NIM supaya akun UMB tidak pernah dianggap "prodi tak dikenal".
            $user->forceFill([
                'nim' => $user->nim ?? ($fallbackCode.sprintf('%02d', (int) $user->cohort_year % 100).sprintf('%06d', static::nextNimSequence())),
                'study_program_id' => $user->study_program_id ?? $program?->id,
            ]);
        });
    }

    /**
     * Akun UMB dengan NIM kode prodi tak dikenal (999/888/777) dan tanpa tautan
     * prodi — untuk uji BR-01 dan panel "prodi tak dikenal" pada dashboard.
     */
    public function withUnknownNim(): static
    {
        return $this->afterMaking(function (User $user): void {
            $code = fake()->randomElement(['777', '888', '999']);

            $user->forceFill([
                'nim' => $code.sprintf('%02d', (int) $user->cohort_year % 100).sprintf('%06d', static::nextNimSequence()),
                'study_program_id' => null,
            ]);
        });
    }

    /**
     * Peserta dari luar UMB: tanpa NIM, wajib mengisi institusi.
     */
    public function external(): static
    {
        return $this->state([
            'account_type' => AccountType::External->value,
            'institution_name' => fake()->company(),
            'cohort_year' => null,
        ])->withProtected(['nim' => null]);
    }

    public function superadmin(): static
    {
        return $this->withProtected(['role' => Role::Superadmin->value]);
    }

    public function admin(): static
    {
        return $this->withProtected(['role' => Role::Admin->value]);
    }

    public function suspended(?string $reason = null): static
    {
        return $this->afterMaking(function (User $user) use ($reason): void {
            $user->forceFill([
                'status' => UserStatus::Suspended->value,
                'suspended_at' => now(),
                'suspended_reason' => $reason ?? $user->suspended_reason ?? 'Melanggar ketentuan platform.',
            ]);
        });
    }

    /**
     * Belum verifikasi email.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    protected static function nextNimSequence(): int
    {
        return ++static::$nimSequence;
    }
}
