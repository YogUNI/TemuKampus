<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Events\HideEvent;
use App\Actions\Events\UnhideEvent;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\HideEventRequest;
use App\Models\Event;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller moderasi acara oleh Superadmin (F-30, docs/05-FEATURE-SPECS-B.md).
 */
class EventModerationController extends Controller
{
    /**
     * Tampilkan daftar acara untuk moderasi Superadmin.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', 'all');
        $visibility = (string) $request->input('visibility', 'all');

        $query = Event::query()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($q) => $q->active()])
            ->latest('id');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhereHas('organization', function (Builder $orgQ) use ($search) {
                        $orgQ->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($status !== 'all' && EventStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($visibility === 'hidden') {
            $query->whereNotNull('hidden_at');
        } elseif ($visibility === 'visible') {
            $query->whereNull('hidden_at');
        }

        $events = $query->paginate(15)->withQueryString();

        // Hitungan ringkasan statistik moderasi
        $counts = [
            'total' => Event::query()->count(),
            'hidden' => Event::query()->whereNotNull('hidden_at')->count(),
            'published' => Event::query()->where('status', EventStatus::Published)->count(),
            'draft' => Event::query()->where('status', EventStatus::Draft)->count(),
            'cancelled' => Event::query()->where('status', EventStatus::Cancelled)->count(),
        ];

        return view('admin.events.index', [
            'events' => $events,
            'search' => $search,
            'status' => $status,
            'visibility' => $visibility,
            'counts' => $counts,
        ]);
    }

    /**
     * Sembunyikan acara dari katalog publik (BR-15, F-30).
     */
    public function hide(
        HideEventRequest $request,
        Event $event,
        HideEvent $action
    ): RedirectResponse {
        Gate::authorize('hide', $event);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($event, $actor, (string) $request->validated('reason'));

            return redirect()
                ->route('admin.events.index')
                ->with('status', 'Event disembunyikan.');
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['event' => $e->getMessage()]);
        }
    }

    /**
     * Tampilkan kembali acara yang disembunyikan (BR-15, F-30).
     */
    public function unhide(
        Request $request,
        Event $event,
        UnhideEvent $action
    ): RedirectResponse {
        Gate::authorize('unhide', $event);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($event, $actor);

            return redirect()
                ->route('admin.events.index')
                ->with('status', 'Event ditampilkan kembali.');
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['event' => $e->getMessage()]);
        }
    }

    /**
     * Pastikan pengguna adalah superadmin aktif.
     */
    protected function authorizeSuperadmin(?User $user): void
    {
        if (! $user || ! $user->isActive() || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
