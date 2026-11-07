<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Role $role
 * @property AccountType $account_type
 * @property string|null $nim
 * @property int|null $study_program_id
 * @property int|null $cohort_year
 * @property string|null $phone
 * @property string|null $avatar_path
 * @property string|null $institution_name
 * @property UserStatus $status
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $terms_accepted_at
 * @property Carbon|null $suspended_at
 * @property string|null $suspended_reason
 * @property string|null $verification_code_hash
 * @property Carbon|null $verification_code_expires_at
 * @property int $verification_attempts
 */
#[Fillable([
    'name',
    'email',
    'password',
    'account_type',
    'study_program_id',
    'cohort_year',
    'phone',
    'institution_name',
    'terms_accepted_at',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * Nilai awal untuk kolom nullable, supaya instance model selalu punya
     * kuncinya (Model::preventAccessingMissingAttributes aktif di non-produksi).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role' => 'user',
        'account_type' => 'umb',
        'status' => 'active',
        'nim' => null,
        'study_program_id' => null,
        'cohort_year' => null,
        'institution_name' => null,
        'phone' => null,
        'avatar_path' => null,
        'suspended_at' => null,
        'suspended_reason' => null,
        'terms_accepted_at' => null,
        'verification_code_hash' => null,
        'verification_code_expires_at' => null,
        'verification_attempts' => 0,
    ];

    /**
     * `role`, `status`, `nim`, `suspended_*` sengaja TIDAK fillable
     * (ARCH §4.2 aturan 10): hanya diubah lewat aksi khusus.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'account_type' => AccountType::class,
            'status' => UserStatus::class,
            'terms_accepted_at' => 'datetime',
            'suspended_at' => 'datetime',
            'cohort_year' => 'integer',
            'verification_code_expires_at' => 'datetime',
            'verification_attempts' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * Fakultas diturunkan dari program studi (tidak disimpan ulang).
     * Eager load lewat `studyProgram.faculty`.
     */
    public function faculty(): ?Faculty
    {
        return $this->studyProgram?->faculty;
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @return HasMany<OrganizationMember, $this>
     */
    public function memberships(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    /**
     * @return BelongsToMany<Organization, $this>
     */
    public function organizations(): BelongsToMany
    {
        return $this->belongsToMany(Organization::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<OrganizerApplication, $this>
     */
    public function organizerApplications(): HasMany
    {
        return $this->hasMany(OrganizerApplication::class);
    }

    /**
     * @return HasMany<OrganizerApplication, $this>
     */
    public function reviewedApplications(): HasMany
    {
        return $this->hasMany(OrganizerApplication::class, 'reviewed_by');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function verifiedRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'verified_by');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function checkedInRegistrations(): HasMany
    {
        return $this->hasMany(Registration::class, 'checked_in_by');
    }

    /**
     * @return HasMany<ModerationLog, $this>
     */
    public function moderationLogs(): HasMany
    {
        return $this->hasMany(ModerationLog::class, 'actor_id');
    }

    /**
     * Periksa apakah status akun aktif.
     */
    public function isActive(): bool
    {
        return $this->status === UserStatus::Active;
    }

    /**
     * Periksa apakah akun sedang ditangguhkan.
     */
    public function isSuspended(): bool
    {
        return $this->status === UserStatus::Suspended;
    }

    /**
     * Periksa apakah pengguna adalah mahasiswa UMB.
     */
    public function isUmbStudent(): bool
    {
        return $this->account_type === AccountType::Umb;
    }

    /**
     * Periksa apakah pengguna adalah pemilik (owner) dari organisasi tertentu (F-09).
     */
    public function isOwnerOf(Organization $organization): bool
    {
        return $this->memberships()
            ->where('organization_id', $organization->id)
            ->where('role', OrganizationRole::Owner)
            ->exists();
    }

    /**
     * Periksa apakah pengguna adalah anggota dari organisasi tertentu (F-09).
     */
    public function isMemberOf(Organization $organization): bool
    {
        return $this->memberships()
            ->where('organization_id', $organization->id)
            ->exists();
    }

    protected ?Organization $cachedActiveOrganization = null;

    protected bool $activeOrganizationResolved = false;

    /**
     * Dapatkan organisasi aktif yang sedang dikelola oleh pengguna (F-09, FR-ORG-009).
     *
     * Membaca `active_organization_id` dari sesi dan memvalidasi keanggotaan
     * pengguna di setiap request. Jika tidak valid / bukan anggota / organisasi
     * berstatus suspended, maka sesi di-reset ke organisasi pertama yang aktif.
     */
    public function activeOrganization(): ?Organization
    {
        if ($this->activeOrganizationResolved) {
            return $this->cachedActiveOrganization;
        }

        $activeId = session('active_organization_id');

        if ($activeId) {
            $query = $this->role === Role::Superadmin
                ? Organization::query()
                : $this->organizations();

            /** @var Organization|null $org */
            $org = $query
                ->where('organizations.id', $activeId)
                ->where('organizations.status', OrganizationStatus::Active)
                ->first();

            if ($org) {
                $this->cachedActiveOrganization = $org;
                $this->activeOrganizationResolved = true;

                return $org;
            }
        }

        // Default: organisasi aktif pertama yang diikuti user (atau organisasi pertama jika Superadmin)
        $defaultQuery = $this->role === Role::Superadmin
            ? Organization::query()
            : $this->organizations();

        /** @var Organization|null $defaultOrg */
        $defaultOrg = $defaultQuery
            ->where('organizations.status', OrganizationStatus::Active)
            ->orderBy('organizations.name')
            ->first();

        if ($defaultOrg) {
            session(['active_organization_id' => $defaultOrg->id]);
        } else {
            session()->forget('active_organization_id');
        }

        $this->cachedActiveOrganization = $defaultOrg;
        $this->activeOrganizationResolved = true;

        return $defaultOrg;
    }

    /**
     * Alihkan organisasi aktif pengguna ke organisasi lain (F-09, FR-ORG-009).
     */
    public function switchOrganization(Organization $organization): bool
    {
        if (! $this->isMemberOf($organization) || $organization->isSuspended()) {
            return false;
        }

        session(['active_organization_id' => $organization->id]);
        $this->cachedActiveOrganization = $organization;
        $this->activeOrganizationResolved = true;

        return true;
    }

    /**
     * Reset memoized organisasi aktif (berguna saat pengujian atau perubahan sesi).
     */
    public function flushActiveOrganizationCache(): void
    {
        $this->cachedActiveOrganization = null;
        $this->activeOrganizationResolved = false;
    }

    /**
     * Tentukan apakah profil pengguna sudah lengkap (FR-AUTH-008, F-05).
     * Profil lengkap = nama terisi, email terverifikasi, nomor WhatsApp terisi,
     * serta NIM terisi bila mahasiswa UMB (atau nama institusi bila eksternal).
     */
    public function isProfileComplete(): bool
    {
        if (empty($this->name) || ! $this->hasVerifiedEmail() || empty($this->phone)) {
            return false;
        }

        if ($this->account_type === AccountType::Umb && empty($this->nim)) {
            return false;
        }

        if (in_array($this->account_type, [AccountType::External, AccountType::Organisasi], true) && empty($this->institution_name)) {
            return false;
        }

        return true;
    }

    /**
     * Alias untuk `isProfileComplete()` sesuai konvensi ARCHITECTURE §7.4.
     */
    public function hasCompleteProfile(): bool
    {
        return $this->isProfileComplete();
    }

    /**
     * Dapatkan rincian status kelengkapan data profil per item (F-05).
     *
     * @return array<string, array{label: string, complete: bool, action_route: string|null, action_label: string|null, target_id: string|null}>
     */
    public function profileCompletionDetails(): array
    {
        $isUmb = $this->account_type === AccountType::Umb;

        $items = [
            'name' => [
                'label' => __('profile.completion.name'),
                'complete' => ! empty($this->name),
                'action_route' => null,
                'action_label' => null,
                'target_id' => 'name',
            ],
            'email' => [
                'label' => __('profile.completion.email'),
                'complete' => $this->hasVerifiedEmail(),
                'action_route' => $this->hasVerifiedEmail() ? null : route('verification.notice'),
                'action_label' => $this->hasVerifiedEmail() ? null : __('profile.completion.action_verify'),
                'target_id' => null,
            ],
            'phone' => [
                'label' => __('profile.completion.phone'),
                'complete' => ! empty($this->phone),
                'action_route' => null,
                'action_label' => ! empty($this->phone) ? null : __('profile.completion.action_fill_phone'),
                'target_id' => 'phone',
            ],
        ];

        if ($isUmb) {
            $items['nim'] = [
                'label' => __('profile.completion.nim'),
                'complete' => ! empty($this->nim),
                'action_route' => null,
                'action_label' => null,
                'target_id' => null,
            ];
        } else {
            $items['institution'] = [
                'label' => __('profile.completion.institution'),
                'complete' => ! empty($this->institution_name),
                'action_route' => null,
                'action_label' => null,
                'target_id' => 'institution_name',
            ];
        }

        return $items;
    }
}
