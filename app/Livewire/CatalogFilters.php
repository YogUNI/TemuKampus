<?php

namespace App\Livewire;

use App\Enums\AccountType;
use App\Enums\OrganizationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Filter katalog acara reaktif Livewire (F-16, Fase 7.8).
 *
 * Mengelola pencarian teks, kategori, waktu pelaksanaan, format,
 * filter harga/SKP, organisasi penyelenggara, dan rekomendasi acara
 * dengan sinkronisasi URL query string secara instan.
 */
class CatalogFilters extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: '')]
    public string $kategori = '';

    #[Url(except: '')]
    public string $waktu = '';

    #[Url(except: '')]
    public string $dari = '';

    #[Url(except: '')]
    public string $sampai = '';

    #[Url(except: '')]
    public string $harga = '';

    #[Url(except: '')]
    public string $skp = '';

    #[Url(except: '')]
    public string $format = '';

    #[Url(except: '')]
    public string $org = '';

    #[Url(except: '')]
    public string $cocok = '';

    #[Url(except: '')]
    public string $arsip = '';

    #[Url(except: 'terdekat')]
    public string $urut = 'terdekat';

    public bool $openFilters = false;

    /**
     * Reset pagination ke halaman 1 saat salah satu filter berubah.
     */
    public function updated(string $propertyName): void
    {
        if ($propertyName !== 'page' && $propertyName !== 'openFilters') {
            $this->resetPage();
        }
    }

    /**
     * Hapus salah satu filter aktif.
     */
    public function clearFilter(string $key): void
    {
        match ($key) {
            'q' => $this->q = '',
            'kategori' => $this->kategori = '',
            'waktu' => $this->waktu = $this->dari = $this->sampai = '',
            'harga' => $this->harga = '',
            'skp' => $this->skp = '',
            'format' => $this->format = '',
            'org' => $this->org = '',
            'cocok' => $this->cocok = '',
            'arsip' => $this->arsip = '',
            'urut' => $this->urut = 'terdekat',
            default => null,
        };

        $this->resetPage();
    }

    /**
     * Hapus semua filter aktif sekaligus.
     */
    public function clearAllFilters(): void
    {
        $this->reset(['q', 'kategori', 'waktu', 'dari', 'sampai', 'harga', 'skp', 'format', 'org', 'cocok', 'arsip']);
        $this->urut = 'terdekat';
        $this->resetPage();
    }

    public function render(): View
    {
        $user = auth()->user();

        /** @var Collection<int, Category> $categories */
        $categories = Category::query()->orderBy('name')->get(['id', 'name', 'slug']);

        /** @var Collection<int, Organization> $organizations */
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
        $trimmedQ = trim($this->q);
        if (mb_strlen($trimmedQ) >= 2) {
            $query->search($trimmedQ);
            $activeFilters[] = [
                'key' => 'q',
                'label' => 'Kata kunci: '.$trimmedQ,
                'simple_label' => 'pencarian '.$trimmedQ,
            ];
        }

        // 2. Kategori (kategori: slug)
        if ($this->kategori !== '') {
            $selectedCategory = $categories->firstWhere('slug', $this->kategori);
            $query->inCategory($this->kategori);
            $catName = $selectedCategory instanceof Category ? $selectedCategory->name : $this->kategori;
            $activeFilters[] = [
                'key' => 'kategori',
                'label' => 'Kategori: '.$catName,
                'simple_label' => 'kategori '.$catName,
            ];
        }

        // 3. Waktu (waktu: hari-ini, pekan-ini, bulan-ini, rentang + dari & sampai)
        if (in_array($this->waktu, ['hari-ini', 'pekan-ini', 'bulan-ini', 'rentang'], true)) {
            $from = null;
            $to = null;
            $periodValid = true;

            if ($this->waktu === 'rentang') {
                $isValidDate = fn ($d): bool => is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) === 1;

                $from = $isValidDate($this->dari) ? $this->dari : null;
                $to = $isValidDate($this->sampai) ? $this->sampai : null;

                if ($from === null && $to === null) {
                    $periodValid = false;
                }
            }

            if ($periodValid) {
                $query->period($this->waktu, $from, $to);
                $waktuLabel = match ($this->waktu) {
                    'hari-ini' => 'Hari ini',
                    'pekan-ini' => 'Minggu ini',
                    'bulan-ini' => 'Bulan ini',
                    'rentang' => ($from && $to) ? "{$from} s.d. {$to}" : ($from ? "Mulai {$from}" : "Sampai {$to}"),
                    default => '',
                };

                $activeFilters[] = [
                    'key' => 'waktu',
                    'label' => 'Waktu: '.$waktuLabel,
                    'simple_label' => 'waktu '.$waktuLabel,
                ];
            }
        }

        // 4. Harga (harga: gratis / berbayar)
        if ($this->harga === 'gratis') {
            $query->freeOnly();
            $activeFilters[] = [
                'key' => 'harga',
                'label' => 'Harga: Gratis',
                'simple_label' => 'harga gratis',
            ];
        } elseif ($this->harga === 'berbayar') {
            $query->paidOnly();
            $activeFilters[] = [
                'key' => 'harga',
                'label' => 'Harga: Berbayar',
                'simple_label' => 'harga berbayar',
            ];
        }

        // 5. SKP (skp: 1 -> skp_points IS NOT NULL (> 0))
        if ($this->skp === '1') {
            $query->withSkp();
            $activeFilters[] = [
                'key' => 'skp',
                'label' => 'Ber-SKP',
                'simple_label' => 'ber-SKP',
            ];
        }

        // 6. Format (format: offline, online, hybrid)
        if (in_array($this->format, ['offline', 'online', 'hybrid'], true)) {
            $query->format($this->format);
            $activeFilters[] = [
                'key' => 'format',
                'label' => 'Format: '.ucfirst($this->format),
                'simple_label' => 'format '.$this->format,
            ];
        }

        // 7. Organisasi (org: slug)
        if ($this->org !== '') {
            $selectedOrg = $organizations->firstWhere('slug', $this->org);
            $query->ofOrganization($this->org);
            $orgName = $selectedOrg instanceof Organization ? $selectedOrg->name : $this->org;
            $activeFilters[] = [
                'key' => 'org',
                'label' => 'Penyelenggara: '.$orgName,
                'simple_label' => 'penyelenggara '.$orgName,
            ];
        }

        // 8. Cocok untuk saya (cocok: 1) -> hanya login + akun UMB (F-16)
        if ($this->cocok === '1' && $user instanceof User && $user->account_type === AccountType::Umb) {
            $query->eligibleFor($user);
            $activeFilters[] = [
                'key' => 'cocok',
                'label' => 'Cocok untuk saya',
                'simple_label' => 'cocok untuk saya',
            ];
        }

        // 9. Arsip (arsip: 1) -> termasuk event yang sudah lewat
        if ($this->arsip === '1') {
            $activeFilters[] = [
                'key' => 'arsip',
                'label' => 'Termasuk arsip',
                'simple_label' => 'arsip',
            ];
        } else {
            $query->activeOrUpcoming();
        }

        // 10. Pengurutan (urut: terdekat (default) / terbaru)
        if ($this->urut === 'terbaru') {
            $query->availableFirst()->orderByNewest();
            $activeFilters[] = [
                'key' => 'urut',
                'label' => 'Urutan: Terbaru',
                'simple_label' => 'urutan terbaru',
            ];
        } else {
            $query->availableFirst()->orderByClosest();
        }

        $events = $query->paginate(12);

        $lastFilter = ! empty($activeFilters) ? end($activeFilters) : null;

        return view('livewire.catalog-filters', [
            'events' => $events,
            'categories' => $categories,
            'organizations' => $organizations,
            'activeFilters' => $activeFilters,
            'lastFilter' => $lastFilter,
        ]);
    }
}
