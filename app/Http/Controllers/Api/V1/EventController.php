<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationGate;
use App\Support\IcsBuilder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

/**
 * Katalog acara untuk aplikasi mobile.
 *
 * Memakai scope model yang sama dengan katalog web (`visible`, `search`,
 * `inCategory`, `format`, `freeOnly`, `activeOrUpcoming`) sehingga hasil filter
 * di aplikasi selalu identik dengan website.
 */
class EventController extends Controller
{
    /**
     * GET /api/v1/events
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:80'],
            'category' => ['nullable', 'string', 'max:80'],
            'format' => ['nullable', 'string', 'in:offline,online,hybrid'],
            'tag' => ['nullable', 'string', 'max:80'],
            'free_only' => ['nullable', 'boolean'],
            'with_skp' => ['nullable', 'boolean'],
            // Nama di aplikasi `suitable_for_me`; di web `cocok`. Keduanya
            // memakai scope Event::eligibleFor() yang sama.
            'suitable_for_me' => ['nullable', 'boolean'],
            'cocok' => ['nullable', 'boolean'],
            'sort' => ['nullable', 'string', 'in:terdekat,terbaru,tersedia'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $query = Event::query()
            ->with(['organization:id,name,slug,logo_path', 'category:id,name,slug'])
            ->withCount(['registrations as registrations_count' => fn (Builder $q) => $q->active()])
            ->visible()
            ->activeOrUpcoming();

        $this->applyFilters($query, $validated, $this->currentUser($request));
        $this->applySort($query, $validated['sort'] ?? 'terdekat');

        $perPage = (int) ($validated['per_page'] ?? 12);

        return EventResource::collection($query->paginate($perPage)->withQueryString());
    }

    /**
     * GET /api/v1/events/{slug}
     */
    /**
     * GET /api/v1/events/{slug}/calendar
     *
     * Berkas .ics agar peserta bisa menambahkan acara ke kalender HP.
     * Isinya dibangun `IcsBuilder` — sama dengan tombol "Tambah ke
     * Kalender" di website.
     */
    public function calendar(string $slug): Response
    {
        $event = Event::query()->visible()->where('slug', $slug)->first();

        abort_if($event === null, 404, 'Acara tidak ditemukan.');

        return response(IcsBuilder::fromEvent($event), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }

    public function show(string $slug): EventResource
    {
        $event = Event::query()
            ->with(['organization:id,name,slug,logo_path', 'category:id,name,slug'])
            ->withCount(['registrations as registrations_count' => fn (Builder $q) => $q->active()])
            ->visible()
            ->where('slug', $slug)
            ->first();

        // Acara draf, disembunyikan, atau milik organisasi non-aktif tidak
        // pernah muncul di aplikasi — sama seperti di web.
        abort_if($event === null, 404, 'Acara tidak ditemukan.');

        return new EventResource($event);
    }

    /**
     * GET /api/v1/events/{slug}/eligibility
     *
     * Status CTA pendaftaran (11 status PRD §7.4.1) dievaluasi `RegistrationGate`
     * — service yang sama dengan halaman detail web.
     */
    public function eligibility(Request $request, string $slug, RegistrationGate $gate): JsonResponse
    {
        $event = Event::query()
            ->with(['organization:id,name,slug', 'category:id,name,slug'])
            ->withCount(['registrations as registrations_count' => fn (Builder $q) => $q->active()])
            ->visible()
            ->where('slug', $slug)
            ->first();

        abort_if($event === null, 404, 'Acara tidak ditemukan.');

        // Endpoint ini publik (tamu perlu melihat label 'Masuk untuk daftar'),
        // tapi bila ada token Bearer, guard Sanctum tetap dipakai agar status
        // CTA-nya akurat untuk pengguna yang sudah masuk.
        $user = $request->user() ?? Auth::guard('sanctum')->user();

        $result = $gate->check($event, $user instanceof User ? $user : null);

        return response()->json([
            'success' => true,
            'data' => [
                'is_eligible' => $result->canRegister,
                'reasons' => $result->message !== null ? [$result->message] : [],
                'cta_state' => $result->state->value,
                'cta_label' => $result->label ?? 'Daftar Sekarang',
                'has_active_ticket' => $result->registration !== null,
                'ticket_code' => $result->registration?->ticket_code,
            ],
        ]);
    }

    /**
     * @param  Builder<Event>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyFilters(Builder $query, array $filters, ?User $user = null): void
    {
        if (! empty($filters['search'])) {
            $query->search((string) $filters['search']);
        }

        if (! empty($filters['category'])) {
            $query->inCategory((string) $filters['category']);
        }

        if (! empty($filters['format'])) {
            $query->format((string) $filters['format']);
        }

        // `tag` di aplikasi berarti organisasi penyelenggara.
        if (! empty($filters['tag'])) {
            $query->ofOrganization((string) $filters['tag']);
        }

        if ($this->truthy($filters['free_only'] ?? null)) {
            $query->freeOnly();
        }

        if ($this->truthy($filters['with_skp'] ?? null)) {
            $query->withSkp();
        }

        // "Cocok untuk saya" (F-16): hanya untuk akun UMB yang login — sama
        // seperti filter `cocok=1` di katalog web.
        $wantsSuitable = $this->truthy($filters['suitable_for_me'] ?? null)
            || $this->truthy($filters['cocok'] ?? null);

        if ($wantsSuitable && $user !== null && $user->account_type === AccountType::Umb) {
            $query->eligibleFor($user);
        }
    }

    /**
     * @param  Builder<Event>  $query
     */
    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'terbaru' => $query->orderByDesc('published_at')->orderByDesc('id'),
            'tersedia' => $query->availableFirst()->orderBy('start_at'),
            default => $query->orderBy('start_at'),
        };
    }

    /**
     * Katalog bersifat publik, tetapi bila aplikasi mengirim token Bearer
     * pengguna tetap dikenali (dipakai filter "cocok untuk saya").
     */
    private function currentUser(Request $request): ?User
    {
        $user = $request->user() ?? Auth::guard('sanctum')->user();

        return $user instanceof User ? $user : null;
    }

    private function truthy(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }
}
