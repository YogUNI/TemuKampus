<?php

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;

/**
 * Every enum case with its Indonesian label from docs/07-MESSAGES-AND-EMAILS.md §7.
 *
 * @return array<int, array{0: BackedEnum, 1: string}>
 */
function enumLabels(): array
{
    return [
        [Role::User, 'Pengguna'],
        [Role::Admin, 'Panitia'],
        [Role::Superadmin, 'Superadmin'],

        [AccountType::Umb, 'Mahasiswa UMB'],
        [AccountType::External, 'Peserta luar UMB'],
        [AccountType::Organisasi, 'Perwakilan organisasi'],

        [UserStatus::Active, 'Aktif'],
        [UserStatus::Suspended, 'Ditangguhkan'],

        [OrganizationType::BemUniversitas, 'BEM Universitas'],
        [OrganizationType::Dpm, 'DPM'],
        [OrganizationType::BemFakultas, 'BEM Fakultas'],
        [OrganizationType::Hima, 'Himpunan Mahasiswa'],
        [OrganizationType::Ukm, 'UKM'],
        [OrganizationType::Ukk, 'UKK'],
        [OrganizationType::Kampus, 'Kampus'],
        [OrganizationType::Lainnya, 'Lainnya'],

        [OrganizationRole::Owner, 'Pemilik'],
        [OrganizationRole::Staff, 'Staf'],

        [OrganizationStatus::Active, 'Aktif'],
        [OrganizationStatus::Suspended, 'Ditangguhkan'],

        [ApplicationStatus::Pending, 'Menunggu'],
        [ApplicationStatus::Approved, 'Disetujui'],
        [ApplicationStatus::Rejected, 'Ditolak'],

        [EventStatus::Draft, 'Draf'],
        [EventStatus::Published, 'Terbit'],
        [EventStatus::Cancelled, 'Dibatalkan'],

        [EventFormat::Offline, 'Tatap muka'],
        [EventFormat::Online, 'Daring'],
        [EventFormat::Hybrid, 'Hibrida'],

        [Audience::Public, 'Terbuka untuk umum'],
        [Audience::UmbOnly, 'Khusus mahasiswa UMB'],
        [Audience::Restricted, 'Terbatas'],

        [RegistrationStatus::PendingVerification, 'Menunggu verifikasi'],
        [RegistrationStatus::NeedsRevision, 'Perlu revisi'],
        [RegistrationStatus::Confirmed, 'Terkonfirmasi'],
        [RegistrationStatus::Rejected, 'Ditolak'],
        [RegistrationStatus::Cancelled, 'Dibatalkan'],
    ];
}

it('returns the Indonesian label for every enum case', function (BackedEnum $case, string $label) {
    expect($case->label())->toBe($label);
})->with(enumLabels());

it('has a label test for every case of every enum', function () {
    $enums = [
        Role::class,
        AccountType::class,
        UserStatus::class,
        OrganizationType::class,
        OrganizationRole::class,
        OrganizationStatus::class,
        ApplicationStatus::class,
        EventStatus::class,
        EventFormat::class,
        Audience::class,
        RegistrationStatus::class,
    ];

    $covered = array_map(
        fn (array $row): string => $row[0]::class.'::'.$row[0]->name,
        enumLabels(),
    );

    foreach ($enums as $enum) {
        foreach ($enum::cases() as $case) {
            expect($covered)->toContain($enum.'::'.$case->name);
        }
    }
});

it('uses lowercase snake_case string values', function (BackedEnum $case) {
    expect($case->value)->toMatch('/^[a-z][a-z0-9_]*$/');
})->with(enumLabels());
