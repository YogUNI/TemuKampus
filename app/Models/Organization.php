<?php

namespace App\Models;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use Database\Factories\OrganizationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property OrganizationType $type
 * @property int|null $faculty_id
 * @property int|null $study_program_id
 * @property string|null $logo_path
 * @property string|null $description
 * @property string|null $instagram
 * @property string|null $contact_email
 * @property OrganizationStatus $status
 */
#[Fillable([
    'name',
    'slug',
    'type',
    'faculty_id',
    'study_program_id',
    'logo_path',
    'description',
    'instagram',
    'contact_email',
])]
class Organization extends Model
{
    /** @use HasFactory<OrganizationFactory> */
    use HasFactory;

    /**
     * `status` tidak fillable: hanya diubah lewat aksi moderasi Superadmin.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => OrganizationType::class,
            'status' => OrganizationStatus::class,
        ];
    }

    /**
     * @return BelongsTo<Faculty, $this>
     */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /**
     * @return BelongsTo<StudyProgram, $this>
     */
    public function studyProgram(): BelongsTo
    {
        return $this->belongsTo(StudyProgram::class);
    }

    /**
     * @return HasMany<Event, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    /**
     * @return HasMany<OrganizationMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(OrganizationMember::class);
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'organization_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * @return HasMany<OrganizerApplication, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(OrganizerApplication::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('status', OrganizationStatus::Active);
    }

    /**
     * Periksa apakah status organisasi aktif.
     */
    public function isActive(): bool
    {
        return $this->status === OrganizationStatus::Active;
    }

    /**
     * Periksa apakah status organisasi ditangguhkan (suspended).
     */
    public function isSuspended(): bool
    {
        return $this->status === OrganizationStatus::Suspended;
    }

    /**
     * Inisial dua huruf untuk poster geometris saat logo/poster belum ada.
     */
    public function initials(): string
    {
        return collect(explode(' ', $this->name))
            ->reject(fn (string $word): bool => in_array(mb_strtolower($word), ['dan', 'of', 'the'], true))
            ->take(2)
            ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
            ->implode('');
    }

    /**
     * Buat slug unik untuk organisasi baru (F-08, BR-17).
     * Jika bentrok, tambahkan sufiks numerik (-2, -3, dst).
     */
    public static function generateUniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'organisasi';
        }

        $slug = $baseSlug;
        $counter = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
