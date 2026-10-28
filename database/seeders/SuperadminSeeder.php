<?php

namespace Database\Seeders;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class SuperadminSeeder extends Seeder
{
    /**
     * Satu akun Superadmin dari `.env` (SEED_SUPERADMIN_EMAIL /
     * SEED_SUPERADMIN_PASSWORD). Tidak pernah di-hard-code.
     */
    public function run(): void
    {
        $email = trim((string) config('temukampus.seed.superadmin_email'));
        $password = (string) config('temukampus.seed.superadmin_password');

        if ($email === '' || $password === '') {
            $this->command?->warn(
                'SuperadminSeeder dilewati: isi SEED_SUPERADMIN_EMAIL dan SEED_SUPERADMIN_PASSWORD di .env.'
            );

            return;
        }

        $user = User::firstOrNew(['email' => $email]);

        $user->forceFill([
            'name' => 'Superadmin TemuKampus',
            // Cast `hashed` yang meng-hash nilainya.
            'password' => $password,
            'role' => Role::Superadmin->value,
            'account_type' => AccountType::External->value,
            'institution_name' => 'Universitas Mercu Buana',
            'status' => UserStatus::Active->value,
            'email_verified_at' => $user->email_verified_at ?? now(),
            'terms_accepted_at' => $user->terms_accepted_at ?? now(),
            'suspended_at' => null,
            'suspended_reason' => null,
        ]);

        $user->save();

        $this->command?->info("SuperadminSeeder: {$email}.");
    }
}
