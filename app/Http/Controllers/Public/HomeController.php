<?php

namespace App\Http\Controllers\Public;

use App\Enums\AccountType;
use App\Models\Category;
use App\Models\Event;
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
            'home.hero.v2',
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.hero', ['events' => $this->heroEvents()])->render(),
        );

        $upcomingHtml = Cache::remember(
            'home.upcoming.v2.'.$audience,
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.upcoming', ['events' => $this->upcomingEvents()])->render(),
        );

        $skpHtml = Cache::remember(
            'home.skp.v2',
            self::CACHE_TTL_SECONDS,
            fn (): string => view('home.sections.skp', ['events' => $this->skpEvents()])->render(),
        );

        $chips = Cache::remember(
            'home.chips.v2',
            self::CACHE_TTL_SECONDS,
            fn (): array => $this->chips(),
        );

        return view('home', [
            'heroHtml' => $heroHtml,
            'upcomingHtml' => $upcomingHtml,
            'skpHtml' => $skpHtml,
            'chips' => $chips,
            'forYou' => $this->forYou($request),
        ]);
    }

    /**
     * Tiga poster terdekat yang sudah punya poster. Selama panitia belum
     * mengunggah poster, slot diisi event terdekat dengan poster geometris
     * bawaan agar hero tidak kosong.
     *
     * @return Collection<int, Event>
     */
    private function heroEvents()
    {
        $withPoster = $this->baseQuery()
            ->whereNotNull('poster_path')
            ->upcoming()
            ->orderBy('start_at')
            ->take(3)
            ->get();

        if ($withPoster->count() === 3) {
            return $withPoster;
        }

        $fallback = $this->baseQuery()
            ->upcoming()
            ->orderBy('start_at')
            ->take(3)
            ->get();

        return $fallback->count() > $withPoster->count() ? $fallback : $withPoster;
    }

    /**
     * "Segera berlangsung": visible + belum berakhir, maks 8 (F-15).
     *
     * @return Collection<int, Event>
     */
    private function upcomingEvents()
    {
        return $this->baseQuery()
            ->where(fn (Builder $query) => $query->whereNull('end_at')->orWhere('end_at', '>=', now()))
            ->availableFirst()
            ->orderBy('start_at')
            ->take(8)
            ->get();
    }

    /**
     * "Ber-SKP": event yang benar-benar memberi poin SKP (0 = tanpa SKP), maks 8.
     *
     * @return Collection<int, Event>
     */
    private function skpEvents()
    {
        return $this->baseQuery()
            ->whereNotNull('skp_points')
            ->where('skp_points', '>', 0)
            ->upcoming()
            ->availableFirst()
            ->orderBy('start_at')
            ->take(8)
            ->get();
    }

    /**
     * Chip filter hero: Gratis, Ber-SKP, Minggu ini, lalu 3 kategori teratas
     * berdasarkan jumlah event tayang.
     *
     * @return array<int, array{label: string, href: string, active: bool}>
     */
    private function chips(): array
    {
        $topCategories = Category::query()
            ->withCount(['events' => fn ($query) => $query->visible()])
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
     * "Cocok untuk kamu": hanya untuk akun UMB dengan prodi dikenal, memakai
     * scope eligibleFor (BR-04) dan mengecualikan event yang sudah didaftari.
     *
     * @return Collection<int, Event>
     */
    private function forYou(Request $request)
    {
        $user = $request->user();

        if ($user === null
            || $user->account_type !== AccountType::Umb
            || $user->study_program_id === null) {
            return collect();
        }

        $registered = Registration::query()
            ->select('event_id')
            ->where('user_id', $user->id)
            ->active();

        return $this->baseQuery()
            ->eligibleFor($user)
            ->whereNotIn('id', $registered)
            ->upcoming()
            ->availableFirst()
            ->orderBy('start_at')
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
