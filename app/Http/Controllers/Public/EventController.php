<?php

namespace App\Http\Controllers\Public;

use App\Enums\AccountType;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use App\Support\EligibilitySummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Katalog dan detail event publik (F-16, F-17, docs/04-DESIGN.md §6.2).
 */
class EventController
{
    /**
     * Katalog acara kampus dengan pencarian dan filter (F-16).
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // Ambil opsi kategori dan organisasi untuk form filter sekaligus dipakai resolusi nama chip
        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'slug']);
        $organizations = Organization::query()
            ->where('status', OrganizationStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name', 'slug']);

        $query = Event::query()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($q) => $q->active()])
            ->visible();

        $activeFilters = [];

        // 1. Pencarian teks (q): teks >= 2 karakter, dipotong 80 karakter (F-16)
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) >= 2) {
            $query->search($q);
            $activeFilters[] = [
                'key' => 'q',
                'label' => 'Kata kunci: '.$q,
                'simple_label' => 'pencarian '.$q,
                'remove_url' => $request->fullUrlWithoutQuery(['q', 'page']),
            ];
        }

        // 2. Kategori (kategori: slug)
        $categorySlug = $request->query('kategori');
        if (is_string($categorySlug) && $categorySlug !== '') {
            $selectedCategory = $categories->firstWhere('slug', $categorySlug);
            $query->inCategory($categorySlug);
            $catName = $selectedCategory instanceof Category ? $selectedCategory->name : $categorySlug;
            $activeFilters[] = [
                'key' => 'kategori',
                'label' => 'Kategori: '.$catName,
                'simple_label' => 'kategori '.$catName,
                'remove_url' => $request->fullUrlWithoutQuery(['kategori', 'page']),
            ];
        }

        // 3. Waktu (waktu: hari-ini, pekan-ini, bulan-ini, rentang + dari & sampai)
        $waktu = $request->query('waktu');
        if (is_string($waktu) && in_array($waktu, ['hari-ini', 'pekan-ini', 'bulan-ini', 'rentang'], true)) {
            $from = null;
            $to = null;
            $periodValid = true;

            if ($waktu === 'rentang') {
                $rawFrom = $request->query('dari');
                $rawTo = $request->query('sampai');
                $isValidDate = fn ($d): bool => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

                $from = $isValidDate($rawFrom) ? (string) $rawFrom : null;
                $to = $isValidDate($rawTo) ? (string) $rawTo : null;

                if ($from === null && $to === null) {
                    $periodValid = false;
                }
            }

            if ($periodValid) {
                $query->period($waktu, $from, $to);
                $waktuLabel = match ($waktu) {
                    'hari-ini' => 'Hari ini',
                    'pekan-ini' => 'Minggu ini',
                    'bulan-ini' => 'Bulan ini',
                    'rentang' => ($from && $to) ? "{$from} s.d. {$to}" : ($from ? "Mulai {$from}" : "Sampai {$to}"),
                };

                $activeFilters[] = [
                    'key' => 'waktu',
                    'label' => 'Waktu: '.$waktuLabel,
                    'simple_label' => 'waktu '.$waktuLabel,
                    'remove_url' => $request->fullUrlWithoutQuery(['waktu', 'dari', 'sampai', 'page']),
                ];
            }
        }

        // 4. Harga (harga: gratis / berbayar)
        $harga = $request->query('harga');
        if ($harga === 'gratis') {
            $query->freeOnly();
            $activeFilters[] = [
                'key' => 'harga',
                'label' => 'Harga: Gratis',
                'simple_label' => 'harga gratis',
                'remove_url' => $request->fullUrlWithoutQuery(['harga', 'page']),
            ];
        } elseif ($harga === 'berbayar') {
            $query->paidOnly();
            $activeFilters[] = [
                'key' => 'harga',
                'label' => 'Harga: Berbayar',
                'simple_label' => 'harga berbayar',
                'remove_url' => $request->fullUrlWithoutQuery(['harga', 'page']),
            ];
        }

        // 5. SKP (skp: 1 -> skp_points IS NOT NULL (> 0))
        $skp = $request->query('skp');
        if ($skp === '1') {
            $query->withSkp();
            $activeFilters[] = [
                'key' => 'skp',
                'label' => 'Ber-SKP',
                'simple_label' => 'ber-SKP',
                'remove_url' => $request->fullUrlWithoutQuery(['skp', 'page']),
            ];
        }

        // 6. Format (format: offline, online, hybrid)
        $format = $request->query('format');
        if (is_string($format) && in_array($format, ['offline', 'online', 'hybrid'], true)) {
            $query->format($format);
            $activeFilters[] = [
                'key' => 'format',
                'label' => 'Format: '.ucfirst($format),
                'simple_label' => 'format '.$format,
                'remove_url' => $request->fullUrlWithoutQuery(['format', 'page']),
            ];
        }

        // 7. Organisasi (org: slug)
        $orgSlug = $request->query('org');
        if (is_string($orgSlug) && $orgSlug !== '') {
            $selectedOrg = $organizations->firstWhere('slug', $orgSlug);
            $query->ofOrganization($orgSlug);
            $orgName = $selectedOrg instanceof Organization ? $selectedOrg->name : $orgSlug;
            $activeFilters[] = [
                'key' => 'org',
                'label' => 'Penyelenggara: '.$orgName,
                'simple_label' => 'penyelenggara '.$orgName,
                'remove_url' => $request->fullUrlWithoutQuery(['org', 'page']),
            ];
        }

        // 8. Cocok untuk saya (cocok: 1) -> hanya login + akun UMB (F-16)
        $cocok = $request->query('cocok');
        if ($cocok === '1' && $user !== null && $user->account_type === AccountType::Umb) {
            $query->eligibleFor($user);
            $activeFilters[] = [
                'key' => 'cocok',
                'label' => 'Cocok untuk saya',
                'simple_label' => 'cocok untuk saya',
                'remove_url' => $request->fullUrlWithoutQuery(['cocok', 'page']),
            ];
        }

        // 9. Arsip (arsip: 1) -> termasuk event yang sudah lewat (default: tidak)
        $arsip = $request->query('arsip');
        if ($arsip === '1') {
            $activeFilters[] = [
                'key' => 'arsip',
                'label' => 'Termasuk arsip',
                'simple_label' => 'arsip',
                'remove_url' => $request->fullUrlWithoutQuery(['arsip', 'page']),
            ];
        } else {
            $query->activeOrUpcoming();
        }

        // 10. Pengurutan (urut: terdekat (default) / terbaru)
        $urut = $request->query('urut');
        if ($urut === 'terbaru') {
            $query->availableFirst()->orderByNewest();
            $activeFilters[] = [
                'key' => 'urut',
                'label' => 'Urutan: Terbaru',
                'simple_label' => 'urutan terbaru',
                'remove_url' => $request->fullUrlWithoutQuery(['urut', 'page']),
            ];
        } else {
            $query->availableFirst()->orderByClosest();
        }

        // 11. Pagination 12 per halaman (F-16)
        $events = $query->paginate(12)->withQueryString();

        // 12. Meta robots noindex untuk kombinasi filter atau halaman selain pertama
        $page = (int) $request->query('page', 1);
        $noIndex = $activeFilters !== [] || $page > 1;

        $lastFilter = ! empty($activeFilters) ? end($activeFilters) : null;

        return view('events.index', [
            'events' => $events,
            'categories' => $categories,
            'organizations' => $organizations,
            'activeFilters' => $activeFilters,
            'lastFilter' => $lastFilter,
            'noIndex' => $noIndex,
            'filters' => [
                'q' => $q,
                'kategori' => $categorySlug,
                'waktu' => $waktu,
                'dari' => $request->query('dari'),
                'sampai' => $request->query('sampai'),
                'harga' => $harga,
                'skp' => $skp,
                'format' => $format,
                'org' => $orgSlug,
                'cocok' => $cocok,
                'arsip' => $arsip,
                'urut' => $urut ?: 'terdekat',
            ],
        ]);
    }

    public function show(Request $request, Event $event): View
    {
        $event->load(['organization.faculty', 'category', 'faculties', 'studyPrograms'])
            ->loadCount(['registrations as registrations_count' => fn ($query) => $query->active()]);

        $this->ensureVisible($event, $request->user());

        return view('events.show', [
            'event' => $event,
            'eligibility' => EligibilitySummary::for($event),
            'remaining' => $this->remainingSeats($event),
            'cta' => $this->callToAction($event),
            'managesEvent' => $request->user() !== null && $this->manages($event, $request->user()),
            'jsonLd' => $this->jsonLd($event),
            'posterUrl' => $event->poster_path
                ? Storage::disk('public')->url($event->poster_path)
                : null,
        ]);
    }

    /**
     * Draft & hidden hanya untuk pengelola/superadmin; cancelled tanpa pendaftar
     * juga tidak boleh dibuka publik. Policy penuh menyusul di Fase 5.
     */
    private function ensureVisible(Event $event, ?User $user): void
    {
        if ($user !== null && $this->manages($event, $user)) {
            return;
        }

        if ($event->status === EventStatus::Draft || $event->hidden_at !== null) {
            abort(404);
        }

        if ($event->status === EventStatus::Cancelled && $event->registrations()->active()->doesntExist()) {
            abort(404);
        }
    }

    private function manages(Event $event, User $user): bool
    {
        if ($user->role === Role::Superadmin) {
            return true;
        }

        return $user->organizations()->where('organizations.id', $event->organization_id)->exists();
    }

    private function remainingSeats(Event $event): ?int
    {
        if ($event->quota === null) {
            return null;
        }

        return max(0, $event->quota - $event->registrations_count);
    }

    /**
     * @return array{label: string, href: string|null, disabled: bool, message: string|null}
     */
    private function callToAction(Event $event): array
    {
        $remaining = $this->remainingSeats($event);

        if ($event->status !== EventStatus::Published || $event->hidden_at !== null) {
            return $this->disabledCta('Belum dibuka', 'Acara ini belum dibuka untuk pendaftaran.');
        }

        if ($event->hasEnded()) {
            return $this->disabledCta('Acara selesai', 'Pendaftaran ditutup karena acara sudah berakhir.');
        }

        if ($remaining === 0) {
            return $this->disabledCta('Kuota penuh', 'Semua slot sudah terisi. Coba acara lain yang masih tersedia.');
        }

        $opensAt = $event->registrationOpensAt();

        if ($opensAt !== null && now()->lessThan($opensAt)) {
            return $this->disabledCta(
                'Dibuka '.$opensAt->translatedFormat('j M'),
                'Pendaftaran dibuka '.$opensAt->translatedFormat('j M Y, H.i').' WIB.',
            );
        }

        $closesAt = $event->registrationClosesAt();

        if ($closesAt !== null && now()->greaterThanOrEqualTo($closesAt)) {
            return $this->disabledCta('Pendaftaran ditutup', 'Pendaftaran ditutup '.$closesAt->translatedFormat('j M Y, H.i').' WIB.');
        }

        return [
            'label' => $event->is_paid ? 'Daftar & bayar' : 'Daftar gratis',
            'href' => url('/e/'.$event->slug.'/daftar'),
            'disabled' => false,
            'message' => null,
        ];
    }

    /**
     * @return array{label: string, href: null, disabled: bool, message: string}
     */
    private function disabledCta(string $label, string $message): array
    {
        return ['label' => $label, 'href' => null, 'disabled' => true, 'message' => $message];
    }

    /**
     * Data terstruktur JSON-LD (schema.org/Event) untuk mesin pencari.
     *
     * @return array<string, mixed>
     */
    private function jsonLd(Event $event): array
    {
        $remaining = $this->remainingSeats($event);

        $location = $event->format === EventFormat::Offline
            ? [
                '@type' => 'Place',
                'name' => $event->location_name,
                'address' => $event->location_address,
            ]
            : [
                '@type' => 'VirtualLocation',
                'url' => route('events.show', $event->slug),
            ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => $event->summary,
            'startDate' => $event->start_at?->toIso8601String(),
            'endDate' => $event->end_at?->toIso8601String(),
            'eventStatus' => $event->status === EventStatus::Cancelled
                ? 'https://schema.org/EventCancelled'
                : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => match ($event->format) {
                EventFormat::Offline => 'https://schema.org/OfflineEventAttendanceMode',
                EventFormat::Online => 'https://schema.org/OnlineEventAttendanceMode',
                EventFormat::Hybrid => 'https://schema.org/MixedEventAttendanceMode',
            },
            'location' => $location,
            'organizer' => [
                '@type' => 'Organization',
                'name' => $event->organization->name,
            ],
            'offers' => array_filter([
                '@type' => 'Offer',
                'price' => $event->is_paid ? $event->price : 0,
                'priceCurrency' => 'IDR',
                'url' => route('events.show', $event->slug),
                'availability' => $remaining === 0
                    ? 'https://schema.org/SoldOut'
                    : 'https://schema.org/InStock',
                'validFrom' => $event->published_at?->toIso8601String(),
            ]),
            'url' => route('events.show', $event->slug),
        ]);
    }
}
