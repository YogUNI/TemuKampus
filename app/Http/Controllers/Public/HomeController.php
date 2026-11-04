<?php

namespace App\Http\Controllers\Public;

use App\Enums\AccountType;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Beranda (F-15, docs/04-DESIGN.md §6.1).
 *
 * Section publik di-cache 60 detik dengan satu kunci; "Cocok untuk kamu"
 * tidak pernah di-cache karena bergantung pada pengguna.
 */
class HomeController
{
    private const CACHE_TTL_SECONDS = 60;

    public function __invoke(Request $request): View
    {
        // Empty state di section "Segera berlangsung" menyebut tautan yang berbeda
        // untuk tamu dan pengguna login, jadi kuncinya ikut status auth.
        $audience = $request->user() ? 'auth' : 'guest';

        /*
         * Section publik di-cache sebagai HTML, bukan model: menyimpan Eloquent
         * Collection di cache store memicu "__PHP_Incomplete_Class" saat cache hit
         * (kelas belum ter-autoload ketika unserialize berjalan).
         */
        $heroHtml = Cache::remember(
            'home.hero.v5.'.$audience,
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.hero', ['events' => $this->heroEvents()])->render(),
        );

        $upcomingHtml = Cache::remember(
            'home.upcoming.v3.'.$audience,
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.upcoming', ['events' => $this->upcomingEvents()])->render(),
        );

        $skpHtml = Cache::remember(
            'home.skp.v3',
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.skp', ['events' => $this->skpEvents()])->render(),
        );

        $categoriesHtml = Cache::remember(
            'home.categories.v1',
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.categories', ['categories' => $this->categories()])->render(),
        );

        $latestHtml = Cache::remember(
            'home.latest.v1',
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.latest', ['events' => $this->latestEvents()])->render(),
        );

        $chips = Cache::remember(
            'home.chips.v3',
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->chips(),
        );

        $stats = Cache::remember(
            'home.stats.v1',
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->stats(),
        );

        $organizationNames = Cache::remember(
            'home.organizations.v1',
            self::CACHE_TTL_SECONDS,
            fn (): array => Organization::query()->active()->orderBy('name')->pluck('name')->all(),
        );

        return view('home', [
            'heroHtml' => $heroHtml,
            'upcomingHtml' => $upcomingHtml,
            'skpHtml' => $skpHtml,
            'chips' => $chips,
            'stats' => $stats,
            'organizationNames' => $organizationNames,
            'categoriesHtml' => $categoriesHtml,
            'latestHtml' => $latestHtml,
            'forYou' => $this->forYou($request),
        ]);
    }

    /**
     * Angka ringkas di bawah kolom cari (F-15): acara yang bisa didaftar,
     * organisasi aktif, dan pendaftaran aktif. Semua skalar supaya aman
     * disimpan di cache.
     *
     * @return array{events: int, organizations: int, registrations: int}
     */
    private function stats(): array
    {
        return [
            'events' => Event::query()->visible()->activeOrUpcoming()->count(),
            'organizations' => Organization::query()->active()->count(),
            'registrations' => Registration::query()->active()->count(),
        ];
    }

    /**
     * Tiga poster event terdekat yang punya poster, diurutkan start_at naik (F-15).
     * Jika event dengan poster kurang dari 3, slot dilengkapi event terdekat lain
     * dengan poster inisial geometris bawaan agar komposisi kartu miring tetap utuh.
     *
     * @return Collection<int, Event>
     */
    private function heroEvents(): Collection
    {
        $events = $this->baseQuery()
            ->activeOrUpcoming()
            ->availableFirst()
            ->orderByRaw('CASE WHEN poster_path IS NOT NULL AND poster_path != "" THEN 0 ELSE 1 END ASC')
            ->orderByClosest()
            ->take(3)
            ->get();

        return $events->sortBy('start_at')->values();
    }

    /**
     * "Segera berlangsung": visible() + end_at >= now, urut start_at naik, maks 8 (F-15).
     *
     * @return Collection<int, Event>
     */
    private function upcomingEvents(): Collection
    {
        return $this->baseQuery()
            ->activeOrUpcoming()
            ->availableFirst()
            ->orderByClosest()
            ->take(8)
            ->get();
    }

    /**
     * "Ber-SKP": skp_points IS NOT NULL (> 0), maks 8, urut start_at naik (F-15).
     *
     * @return Collection<int, Event>
     */
    private function skpEvents(): Collection
    {
        return $this->baseQuery()
            ->withSkp()
            ->activeOrUpcoming()
            ->availableFirst()
            ->orderByClosest()
            ->take(8)
            ->get();
    }

    /**
     * Chip filter hero: Gratis, Ber-SKP, Minggu ini, lalu 3 kategori teratas
     * berdasarkan jumlah event aktif (F-15).
     *
     * @return array<int, array{label: string, href: string, active: bool}>
     */
    private function chips(): array
    {
        $topCategories = Category::query()
            ->withCount(['events' => function ($query): void {
                /** @var Builder<Event> $query */
                $query->visible()->activeOrUpcoming();
            }])
            ->orderByDesc('events_count')
            ->orderBy('sort_order')
            ->take(3)
            ->get();

        $chips = [
            ['label' => 'Gratis', 'href' => url('/acara?harga=gratis'), 'active' => false],
            ['label' => 'Ber-SKP', 'href' => url('/acara?skp=1'), 'active' => false],
            ['label' => 'Minggu ini', 'href' => url('/acara?waktu=pekan-ini'), 'active' => false],
        ];

        foreach ($topCategories as $category) {
            $chips[] = [
                'label' => $category->name,
                'href' => url('/acara?kategori='.$category->slug),
                'active' => false,
            ];
        }

        return $chips;
    }

    /**
     * Kategori untuk strip "Telusuri per kategori" (F-15): hanya kategori yang
     * punya acara aktif/akan datang, urut jumlah acara terbanyak.
     *
     * @return Collection<int, Category>
     */
    private function categories(): Collection
    {
        return Category::query()
            ->withCount(['events' => function ($query): void {
                /** @var Builder<Event> $query */
                $query->visible()->activeOrUpcoming();
            }])
            ->whereHas('events', function ($query): void {
                /** @var Builder<Event> $query */
                $query->visible()->activeOrUpcoming();
            })
            ->orderByDesc('events_count')
            ->orderBy('sort_order')
            ->take(6)
            ->get();
    }

    /**
     * "Baru ditambahkan": tiga acara yang paling baru dipublikasikan (F-15).
     *
     * @return Collection<int, Event>
     */
    private function latestEvents(): Collection
    {
        return $this->baseQuery()
            ->activeOrUpcoming()
            ->availableFirst()
            ->orderByDesc('created_at')
            ->take(3)
            ->get();
    }

    /**
     * "Cocok untuk kamu": hanya untuk akun UMB dengan prodi dikenal (F-15, BR-04):
     * eligibleFor(user) + belum terdaftar aktif, maks 8; disembunyikan bila kosong.
     * Tidak pernah di-cache.
     *
     * @return Collection<int, Event>
     */
    private function forYou(Request $request): Collection
    {
        $user = $request->user();

        if ($user === null
            || $user->account_type !== AccountType::Umb
            || $user->study_program_id === null) {
            return new Collection;
        }

        return $this->baseQuery()
            ->eligibleFor($user)
            ->whereDoesntHave('registrations', fn (Builder $query) => $query->where('user_id', $user->id)->active())
            ->activeOrUpcoming()
            ->availableFirst()
            ->orderByClosest()
            ->take(8)
            ->get();
    }

    /**
     * Query dasar section publik: event tayang + relasi + hitungan kuota aktif.
     *
     * @return Builder<Event>
     */
    private function baseQuery(): Builder
    {
        return Event::query()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
            ->visible();
    }
}
