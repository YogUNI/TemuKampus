<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\PosterVariant;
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
 * @property int|null $hidden_by
 * @property string|null $hidden_reason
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
     * @return BelongsTo<User, $this>
     */
    public function hiddenBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hidden_by');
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
        $query->where('status', EventStatus::Published)
            ->whereNull('hidden_at')
            // Organisasi yang ditangguhkan ikut tidak menampilkan acaranya (FR-SA-005)
            ->whereHas('organization', fn (Builder $org) => $org->where('status', OrganizationStatus::Active));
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
     * Pencarian pada judul, ringkasan, dan nama organisasi penyelenggara (F-16).
     * Maksimal 80 karakter, karakter % dan _ di-escape secara aman.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $term = mb_substr(trim($term), 0, 80);

        if ($term === '') {
            return;
        }

        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('title', 'like', $like)
                ->orWhere('summary', 'like', $like)
                ->orWhereHas('organization', fn (Builder $q) => $q->where('name', 'like', $like));
        });
    }

    /**
     * Filter hanya acara gratis (F-16, Arch §4.2).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function freeOnly(Builder $query): void
    {
        $query->where('is_paid', false);
    }

    /**
     * Filter hanya acara berbayar (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function paidOnly(Builder $query): void
    {
        $query->where('is_paid', true);
    }

    /**
     * Filter acara yang memiliki poin SKP (F-15, F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withSkp(Builder $query): void
    {
        $query->whereNotNull('skp_points')->where('skp_points', '>', 0);
    }

    /**
     * Filter acara berdasarkan kategori (ID, slug, atau model Category) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inCategory(Builder $query, Category|int|string $category): void
    {
        if ($category instanceof Category) {
            $query->where('category_id', $category->id);

            return;
        }

        if (is_int($category) || ctype_digit((string) $category)) {
            $query->where('category_id', (int) $category);

            return;
        }

        $query->whereHas('category', fn (Builder $q) => $q->where('slug', (string) $category));
    }

    /**
     * Filter acara berdasarkan format penyelenggaraan (offline, online, hybrid) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function format(Builder $query, EventFormat|string $format): void
    {
        if ($format instanceof EventFormat) {
            $query->where('format', $format->value);

            return;
        }

        $enum = EventFormat::tryFrom($format);
        $val = $enum ? $enum->value : $format;

        $query->where('format', $val);
    }

    /**
     * Filter acara berdasarkan organisasi penyelenggara (ID, slug, atau model Organization) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofOrganization(Builder $query, Organization|int|string $organization): void
    {
        if ($organization instanceof Organization) {
            $query->where('organization_id', $organization->id);

            return;
        }

        if (is_int($organization) || ctype_digit((string) $organization)) {
            $query->where('organization_id', (int) $organization);

            return;
        }

        $query->whereHas('organization', fn (Builder $q) => $q->where('slug', (string) $organization));
    }

    /**
     * Filter acara berdasarkan periode waktu ('hari-ini', 'pekan-ini', 'bulan-ini', 'rentang') (F-16).
     *
     * Event berlangsung yang beririsan dengan rentang waktu diikutsertakan:
     * start_at <= window_end AND (end_at IS NULL OR end_at >= window_start).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function period(Builder $query, string $period, ?string $from = null, ?string $to = null): void
    {
        $tz = 'Asia/Jakarta';
        $now = now($tz);

        [$start, $end] = match ($period) {
            'hari-ini' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'pekan-ini' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'bulan-ini' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'rentang' => [
                $from ? Carbon::parse($from, $tz)->startOfDay() : null,
                $to ? Carbon::parse($to, $tz)->endOfDay() : null,
            ],
            default => [null, null],
        };

        if ($start !== null && $end !== null) {
            $query->where(function (Builder $q) use ($start, $end): void {
                $q->where('start_at', '<=', $end)
                    ->where(function (Builder $sub) use ($start): void {
                        $sub->whereNull('end_at')
                            ->orWhere('end_at', '>=', $start);
                    });
            });
        } elseif ($start !== null) {
            $query->where(function (Builder $q) use ($start): void {
                $q->whereNull('end_at')
                    ->orWhere('end_at', '>=', $start);
            });
        } elseif ($end !== null) {
            $query->where('start_at', '<=', $end);
        }
    }

    /**
     * Filter acara yang sedang atau akan berlangsung (end_at >= now atau start_at >= now) (F-15, F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activeOrUpcoming(Builder $query): void
    {
        $query->where(function (Builder $q): void {
            $q->where('end_at', '>=', now())
                ->orWhere(function (Builder $sub): void {
                    $sub->whereNull('end_at')
                        ->where('start_at', '>=', now());
                });
        });
    }

    /**
     * Filter acara yang sudah selesai (arsip) (end_at < now) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function archived(Builder $query): void
    {
        $query->whereNotNull('end_at')->where('end_at', '<', now());
    }

    /**
     * Urutkan acara berdasarkan waktu mulai terdekat (start_at ascending) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderByClosest(Builder $query): void
    {
        $query->orderBy('start_at', 'asc');
    }

    /**
     * Urutkan acara berdasarkan publikasi terbaru (published_at descending) (F-16).
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function orderByNewest(Builder $query): void
    {
        $query->orderByDesc('published_at');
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
     * Tentukan apakah format acara berlangsung daring (online).
     */
    public function isOnline(): bool
    {
        return $this->format === EventFormat::Online;
    }

    /**
     * Tentukan apakah format acara berlangsung tatap muka (offline).
     */
    public function isOffline(): bool
    {
        return $this->format === EventFormat::Offline;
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

        if ($variant !== null && $variant !== '') {
            $variantUrl = $this->posterVariantUrl($variant);

            if ($variantUrl !== null) {
                return $variantUrl;
            }
        }

        $disk = Storage::disk('public');

        if ($disk->exists($this->poster_path)) {
            return $disk->url($this->poster_path);
        }

        // E-21: Poster dihapus/rusak di disk -> log peringatan dan kembalikan URL fallback bermotif tiket
        Log::warning("Poster event [ID: {$this->id}, Path: {$this->poster_path}] tidak ditemukan di disk publik.");

        return $this->posterFallbackUrl();
    }

    /**
     * URL satu varian poster berdasarkan lebarnya, atau null bila varian itu
     * belum ada di disk. Dipakai srcset dan serializer API supaya setiap
     * permukaan mengambil ukuran terdekat tanpa menebak-nebak.
     */
    public function posterVariantUrl(string|int $width): ?string
    {
        if (! $this->poster_path) {
            return null;
        }

        $variantPath = preg_replace('/\.webp$/i', "_{$width}.webp", $this->poster_path);

        if (! is_string($variantPath)) {
            return null;
        }

        $disk = Storage::disk('public');

        return $disk->exists($variantPath) ? $disk->url($variantPath) : null;
    }

    /**
     * Poster varian kartu (600px) untuk grid/list aplikasi.
     */
    public function posterCardUrl(): ?string
    {
        return $this->posterVariantUrl(PosterVariant::Card->value);
    }

    /**
     * Poster varian thumbnail (240px) untuk tiket & ringkasan pendaftaran.
     */
    public function posterThumbUrl(): ?string
    {
        return $this->posterVariantUrl(PosterVariant::Thumb->value);
    }

    /**
     * Seluruh varian poster yang tersedia, mis.
     * `['hero' => url, 'card' => url, ...]` — dipakai serializer API v1.
     *
     * @return array<string, string>
     */
    public function posterVariants(): array
    {
        $variants = [];

        foreach (PosterVariant::cases() as $variant) {
            $url = $this->posterVariantUrl($variant->value);

            if ($url !== null) {
                $variants[strtolower($variant->name)] = $url;
            }
        }

        return $variants;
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

        $candidates = [];

        foreach (PosterVariant::widths() as $width) {
            $url = $this->posterVariantUrl($width);

            if ($url !== null) {
                $candidates[] = "{$url} {$width}w";
            }
        }

        if ($candidates !== []) {
            return implode(', ', $candidates);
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
