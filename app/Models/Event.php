<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Support\EligibilitySummary;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * @property EventStatus $status
 * @property EventFormat $format
 * @property Audience $audience
 * @property CarbonImmutable|Carbon|null $start_at
 * @property CarbonImmutable|Carbon|null $end_at
 * @property CarbonImmutable|Carbon|null $registration_open_at
 * @property CarbonImmutable|Carbon|null $registration_close_at
 * @property CarbonImmutable|Carbon|null $published_at
 * @property CarbonImmutable|Carbon|null $hidden_at
 * @property CarbonImmutable|Carbon|null $cancelled_at
 * @property int|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property bool $is_paid
 * @property int|null $quota
 * @property string|null $online_url
 * @property string|null $wa_group_link
 */
#[Fillable([
    'organization_id',
    'created_by',
    'category_id',
    'title',
    'slug',
    'summary',
    'description',
    'poster_path',
    'format',
    'location_name',
    'location_address',
    'online_url',
    'start_at',
    'end_at',
    'registration_open_at',
    'registration_close_at',
    'quota',
    'is_paid',
    'price',
    'use_unique_code',
    'payment_bank_name',
    'payment_account_number',
    'payment_account_name',
    'payment_qris_path',
    'payment_instructions',
    'skp_points',
    'certificate_provided',
    'audience',
    'cohort_min',
    'cohort_max',
    'wa_group_link',
])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * `status`, `published_at`, `hidden_*` tidak fillable: hanya diubah lewat
     * Action (PublishEvent, CancelEvent, HideEvent) atau Superadmin.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'format' => EventFormat::class,
            'audience' => Audience::class,
            'status' => EventStatus::class,
            // BR-13: hanya boleh dibaca peserta `confirmed` lewat Policy.
            'online_url' => 'encrypted',
            'wa_group_link' => 'encrypted',
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'registration_open_at' => 'datetime',
            'registration_close_at' => 'datetime',
            'published_at' => 'datetime',
            'hidden_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_paid' => 'boolean',
            'use_unique_code' => 'boolean',
            'certificate_provided' => 'boolean',
            'quota' => 'integer',
            'price' => 'integer',
            'skp_points' => 'integer',
            'cohort_min' => 'integer',
            'cohort_max' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Organization, $this>
     */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function hider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    /**
     * @return BelongsToMany<Faculty, $this>
     */
    public function faculties(): BelongsToMany
    {
        return $this->belongsToMany(Faculty::class, 'event_faculties');
    }

    /**
     * @return BelongsToMany<StudyProgram, $this>
     */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(StudyProgram::class, 'event_study_programs');
    }

    /**
     * @return HasMany<EventFormField, $this>
     */
    public function formFields(): HasMany
    {
        return $this->hasMany(EventFormField::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<Registration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', EventStatus::Published);
    }

    /**
     * Katalog publik: sudah terbit dan tidak sedang disembunyikan (ARCH §4.2).
     */
    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('status', EventStatus::Published)->whereNull('hidden_at');
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function upcoming(Builder $query): void
    {
        $query->where('start_at', '>', now());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ongoing(Builder $query): void
    {
        $query->where('start_at', '<=', now())->where('end_at', '>=', now());
    }

    /**
     * Pencarian sederhana pada judul dan ringkasan.
     */
    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = trim($term);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like);
        });
    }

    /**
     * BR-04: event yang boleh didaftari pengguna ini.
     *
     * `public` = akun terverifikasi; `umb_only` = akun UMB; `restricted` = UMB
     * yang lolos (a) fakultas ATAU prodi (OR) dan (b) rentang angkatan (AND).
     * Pengguna tanpa prodi dikenal tidak lolos event `restricted`.
     *
     * Dipakai beranda ("Cocok untuk kamu") dan filter katalog; EligibilityChecker
     * (Fase 7) memakai scope yang sama agar aturannya tunggal.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function eligibleFor(Builder $query, User $user): void
    {
        $isUmb = $user->account_type === AccountType::Umb;
        $isVerified = $user->email_verified_at !== null;

        // Fakultas pengguna diturunkan dari prodi; query eksplisit agar tidak
        // memicu lazy loading (Model::preventLazyLoading aktif di non-produksi).
        $facultyId = $user->study_program_id === null
            ? null
            : StudyProgram::query()->whereKey($user->study_program_id)->value('faculty_id');

        $query->where(function (Builder $query) use ($isUmb, $isVerified, $facultyId, $user): void {
            if (! $isVerified && ! $isUmb) {
                // Akun belum terverifikasi dan bukan mahasiswa UMB: tidak ada yang cocok.
                $query->whereRaw('1 = 0');

                return;
            }

            if ($isVerified) {
                $query->orWhere('audience', Audience::Public);
            }

            if (! $isUmb) {
                return;
            }

            $query->orWhere('audience', Audience::UmbOnly);

            if ($user->study_program_id === null) {
                return;
            }

            $query->orWhere(function (Builder $query) use ($facultyId, $user): void {
                $query->where('audience', Audience::Restricted)
                    // (a) daftar kosong = tanpa syarat; kalau ada, fakultas ATAU prodi
                    ->where(function (Builder $query) use ($facultyId, $user): void {
                        $query->where(function (Builder $query): void {
                            $query->whereDoesntHave('faculties')
                                ->whereDoesntHave('studyPrograms');
                        })
                            ->orWhereHas('faculties', fn (Builder $query) => $query->whereKey($facultyId))
                            ->orWhereHas('studyPrograms', fn (Builder $query) => $query->whereKey($user->study_program_id));
                    })
                    // (b) rentang angkatan
                    ->where(function (Builder $query) use ($user): void {
                        $query->whereNull('cohort_min')
                            ->orWhere('cohort_min', '<=', $user->cohort_year);
                    })
                    ->where(function (Builder $query) use ($user): void {
                        $query->whereNull('cohort_max')
                            ->orWhere('cohort_max', '>=', $user->cohort_year);
                    });
            });
        });
    }

    /**
     * Urutkan yang masih ada slot lebih dulu, lalu yang terdekat (F-15).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function availableFirst(Builder $query): void
    {
        $query->orderByRaw('(quota is null or registrations_count < quota) desc');
    }

    /**
     * Jumlah pendaftaran yang dihitung terhadap kuota (BR-06). Memakai
     * `withCount(['registrations as registrations_count' => fn ($q) => $q->active()])`
     * bila daftar event diambil sekaligus, agar tidak N+1.
     *
     * @return Attribute<int, never>
     */
    protected function registrationsCount(): Attribute
    {
        return Attribute::get(function (): int {
            $preloaded = $this->attributes['registrations_count'] ?? null;

            return $preloaded === null ? $this->registrations()->active()->count() : (int) $preloaded;
        });
    }

    /**
     * Pembukaan pendaftaran; default `published_at` (BR-05).
     */
    public function registrationOpensAt(): ?CarbonInterface
    {
        return $this->registration_open_at ?? $this->published_at;
    }

    /**
     * Penutupan pendaftaran; default `start_at` (BR-05).
     */
    public function registrationClosesAt(): ?CarbonInterface
    {
        return $this->registration_close_at ?? $this->start_at;
    }

    public function hasEnded(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return $this->end_at !== null && $now->greaterThanOrEqualTo($this->end_at);
    }

    /**
     * Syarat waktu & status pendaftaran (BR-05). Kuota (BR-06) dan eligibilitas
     * (BR-04) diperiksa terpisah oleh RegisterToEvent / EligibilityChecker.
     */
    public function isRegistrable(?CarbonInterface $now = null): bool
    {
        $now ??= now();

        if ($this->status !== EventStatus::Published || $this->hidden_at !== null) {
            return false;
        }

        if ($this->hasEnded($now)) {
            return false;
        }

        $opensAt = $this->registrationOpensAt();

        if ($opensAt !== null && $now->lessThan($opensAt)) {
            return false;
        }

        $closesAt = $this->registrationClosesAt();

        return $closesAt === null || $now->lessThan($closesAt);
    }

    /**
     * Tentukan apakah acara berstatus draf.
     */
    public function isDraft(): bool
    {
        return $this->status === EventStatus::Draft;
    }

    /**
     * Tentukan apakah acara berstatus terbit (published).
     */
    public function isPublished(): bool
    {
        return $this->status === EventStatus::Published;
    }

    /**
     * Tentukan apakah acara telah dibatalkan.
     */
    public function isCancelled(): bool
    {
        return $this->status === EventStatus::Cancelled;
    }

    /**
     * Tentukan apakah acara sedang disembunyikan oleh Superadmin.
     */
    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    /**
     * Tentukan apakah acara pernah dipublikasikan (slug terkunci, Errata #6).
     */
    public function wasEverPublished(): bool
    {
        return $this->published_at !== null;
    }

    /**
     * Dapatkan URL poster event untuk varian tertentu (atau varian utama).
     * Jika file tidak ada atau rusak (E-21), catat peringatan dan kembalikan fallback.
     */
    public function posterUrl(?string $variant = null): ?string
    {
        if (! $this->poster_path) {
            return null;
        }

        $disk = Storage::disk('public');
        $path = $this->poster_path;

        if ($variant === '800') {
            $variantPath = preg_replace('/\.webp$/i', '_800.webp', $path);
            if ($variantPath && $disk->exists($variantPath)) {
                return $disk->url($variantPath);
            }
        } elseif ($variant === '1200') {
            $variantPath = preg_replace('/\.webp$/i', '_1200.webp', $path);
            if ($variantPath && $disk->exists($variantPath)) {
                return $disk->url($variantPath);
            }
        }

        if ($disk->exists($path)) {
            return $disk->url($path);
        }

        // E-21: Poster dihapus/rusak di disk -> log peringatan dan kembalikan URL fallback bermotif tiket
        Log::warning("Poster event [ID: {$this->id}, Path: {$path}] tidak ditemukan di disk publik.");

        return $this->posterFallbackUrl();
    }

    /**
     * URL fallback gambar bermotif tiket bila file poster rusak/hilang (E-21).
     */
    public function posterFallbackUrl(): string
    {
        return asset('images/poster-fallback.svg');
    }

    /**
     * Dapatkan atribut srcset untuk gambar responsif (800w, 1200w) (ARCHITECTURE §15.2).
     */
    public function posterSrcset(): ?string
    {
        if (! $this->poster_path) {
            return null;
        }

        $url800 = $this->posterUrl('800');
        $url1200 = $this->posterUrl('1200');

        if ($url800 && $url1200 && $url800 !== $url1200) {
            return "{$url800} 800w, {$url1200} 1200w";
        }

        $urlMain = $this->posterUrl();

        return $urlMain ? "{$urlMain} 1200w" : null;
    }

    /**
     * Teks alternatif poster acara (F-11: alt = "Poster <judul>").
     */
    public function posterAlt(): string
    {
        return 'Poster '.$this->title;
    }

    /**
     * Dapatkan URL berkas QRIS pembayaran di disk publik (F-13).
     */
    public function qrisUrl(): ?string
    {
        if (! $this->payment_qris_path) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($this->payment_qris_path)
            ? $disk->url($this->payment_qris_path)
            : null;
    }

    /**
     * Ringkasan kalimat syarat kelayakan peserta (F-12, BR-04).
     */
    public function eligibilitySummary(): string
    {
        return EligibilitySummary::for($this);
    }
}
