<?php

namespace Database\Factories;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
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

        return $this->state([
            'account_type' => AccountType::Umb->value,
            'cohort_year' => $cohort,
        ])->afterMaking(function (User $user): void {
            // Dihitung per model (bukan per factory) agar `->count(n)` tetap unik.
            $user->forceFill([
                'nim' => fake()->randomElement(self::STUDY_PROGRAM_CODES)
                    .sprintf('%02d', (int) $user->cohort_year % 100)
                    .sprintf('%06d', static::nextNimSequence()),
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

    public function suspended(): static
    {
        return $this->withProtected([
            'status' => UserStatus::Suspended->value,
            'suspended_at' => now(),
            'suspended_reason' => 'Melanggar ketentuan platform.',
        ]);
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
