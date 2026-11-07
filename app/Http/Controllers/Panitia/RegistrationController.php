<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\Registration\ApproveRegistration;
use App\Actions\Registration\AttendanceSheet;
use App\Actions\Registration\BulkApproveRegistrations;
use App\Actions\Registration\CancelCheckIn;
use App\Actions\Registration\CheckInParticipant;
use App\Actions\Registration\ExportRegistrationsCsv;
use App\Actions\Registration\RejectRegistration;
use App\Actions\Registration\RequestRevision;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Exceptions\RegistrationException;
use App\Http\Requests\Panitia\RejectRegistrationRequest;
use App\Http\Requests\Panitia\RequestRevisionRequest;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pengelolaan daftar pendaftar acara panitia (F-25, docs/05-FEATURE-SPECS-B.md).
 *
 * Menampilkan tabel peserta acara dengan ringkasan jumlah per status, filter status
 * (default: semua aktif), pencarian nama/NIM/tiket, pengurutan, dan paginasi.
 */
class RegistrationController
{
    /**
     * Tampilkan daftar pendaftar acara organisasi.
     */
    public function index(Request $request, Event $event): View
    {
        Gate::authorize('viewRegistrants', $event);

        $event->loadMissing('organization');

        // Ringkasan jumlah per status dalam 1 query efisien
        $rawCounts = $event->registrations()
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status')
            ->all();

        $counts = [
            'all' => (int) array_sum($rawCounts),
            'pending_verification' => (int) ($rawCounts[RegistrationStatus::PendingVerification->value] ?? 0),
            'needs_revision' => (int) ($rawCounts[RegistrationStatus::NeedsRevision->value] ?? 0),
            'confirmed' => (int) ($rawCounts[RegistrationStatus::Confirmed->value] ?? 0),
            'rejected' => (int) ($rawCounts[RegistrationStatus::Rejected->value] ?? 0),
            'cancelled' => (int) ($rawCounts[RegistrationStatus::Cancelled->value] ?? 0),
        ];
        $counts['active'] = $counts['pending_verification'] + $counts['needs_revision'] + $counts['confirmed'];

        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', 'semua_aktif');
        $sort = (string) $request->input('sort', 'waktu_desc');

        if (! in_array($status, ['semua_aktif', 'semua', 'pending_verification', 'needs_revision', 'confirmed', 'rejected', 'cancelled'], true)) {
            $status = 'semua_aktif';
        }

        if (! in_array($sort, ['waktu_desc', 'waktu_asc', 'nama_asc', 'nama_desc', 'nim_asc', 'nim_desc'], true)) {
            $sort = 'waktu_desc';
        }

        $query = $event->registrations()
            ->with(['user.studyProgram.faculty']);

        // Filter status (default: semua aktif)
        if ($status === 'semua_aktif') {
            $query->whereIn('status', Registration::activeStatusValues());
        } elseif ($status !== 'semua') {
            $query->where('status', $status);
        }

        // Pencarian nama, NIM, atau kode tiket
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->whereHas('user', function (Builder $userQuery) use ($search) {
                    $userQuery->where(function (Builder $inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
                })->orWhere('ticket_code', 'like', "%{$search}%");
            });
        }

        // Pengurutan berdasarkan nama, NIM, atau waktu daftar
        match ($sort) {
            'waktu_asc' => $query->orderBy('registrations.created_at', 'asc')->orderBy('registrations.id', 'asc'),
            'nama_asc' => $query->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            )->orderBy('registrations.id', 'asc'),
            'nama_desc' => $query->orderBy(
                User::select('name')->whereColumn('users.id', 'registrations.user_id'),
                'desc'
            )->orderBy('registrations.id', 'desc'),
            'nim_asc' => $query->orderBy(
                User::select('nim')->whereColumn('users.id', 'registrations.user_id'),
                'asc'
            )->orderBy('registrations.id', 'asc'),
            'nim_desc' => $query->orderBy(
                User::select('nim')->whereColumn('users.id', 'registrations.user_id'),
                'desc'
            )->orderBy('registrations.id', 'desc'),
            default => $query->orderBy('registrations.created_at', 'desc')->orderBy('registrations.id', 'desc'),
        };

        $registrations = $query->paginate(20)->withQueryString();

        // Deteksi checksum (hash) duplikat pada pendaftaran di halaman ini (BR-22)
        $pageHashes = $registrations->getCollection()->pluck('payment_proof_hash')->filter()->unique()->all();
        $duplicateHashes = [];

        if (! empty($pageHashes)) {
            $duplicateHashes = Registration::query()
                ->where('event_id', $event->id)
                ->whereIn('payment_proof_hash', $pageHashes)
                ->groupBy('payment_proof_hash')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('payment_proof_hash')
                ->flip()
                ->all();
        }

        return view('panitia.registrations.index', [
            'event' => $event,
            'organization' => $event->organization,
            'registrations' => $registrations,
            'counts' => $counts,
            'status' => $status,
            'search' => $search,
            'sort' => $sort,
            'duplicateHashes' => $duplicateHashes,
        ]);
    }

    /**
     * Ekspor data peserta acara ke format CSV streaming aman (F-25, Step 9.6, ARCH §10.4).
     *
     * Streaming dengan chunk(500), BOM UTF-8 untuk Excel, proteksi Formula Injection (CWE-1236),
     * serta filter status (default: confirmed, ?status=semua untuk semua).
     */
    public function csv(
        Request $request,
        Event $event,
        ExportRegistrationsCsv $action
    ): StreamedResponse {
        Gate::authorize('exportSheet', $event);

        return $action->handle($event, $request->query());
    }

    /**
     * Unduh atau pratinjau lembar daftar hadir acara dalam format PDF ramah cetak A4 (F-27, Step 9.7, ARCH §7.8, §10.4).
     */
    public function sheet(
        Request $request,
        Event $event,
        AttendanceSheet $action
    ): Response {
        Gate::authorize('exportSheet', $event);

        return $action->render($event, $request->query());
    }

    /**
     * Alirkan (stream) berkas bukti pembayaran terotorisasi dari disk privat (docs/02-ARCHITECTURE.md §10.4 & §12, F-25).
     *
     * Hanya dapat diakses oleh panitia organisasi pemilik acara atau Superadmin.
     * Mengalirkan berkas dari disk privat 'proofs' dengan header keamanan:
     * - Content-Disposition: inline
     * - X-Content-Type-Options: nosniff
     * - Cache-Control: private
     */
    public function proof(Request $request, Registration $registration, ProofStorage $storage): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Rute area /panitia hanya dapat diakses oleh admin atau superadmin
        if (! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            abort(403, 'Hanya panitia atau superadmin yang dapat mengakses rute ini.');
        }

        Gate::authorize('viewProof', $registration);

        if (! $registration->payment_proof_path) {
            abort(404, 'Bukti bayar tidak ditemukan.');
        }

        return $storage->response($registration->payment_proof_path);
    }

    /**
     * Halaman Verifikasi Pembayaran: Menampilkan daftar seluruh acara yang memerlukan
     * peninjauan bukti transfer pendaftar (F-26).
     */
    public function queueHub(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            abort(403, 'Hanya panitia atau superadmin yang dapat mengakses rute ini.');
        }

        $organization = $user->activeOrganization();

        if (! $organization instanceof Organization) {
            if ($user->role === Role::Superadmin) {
                return redirect()->route('admin.dashboard');
            }

            return redirect()->route('organizer.events.index');
        }

        $tab = (string) $request->input('tab', 'perlu-tindakan');
        $search = trim((string) $request->input('q', ''));

        // Query acara milik organisasi aktif beserta penghitungan pendaftar per status
        $eventsQuery = $organization->events()
            ->with(['category'])
            ->withCount([
                'registrations as pending_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::PendingVerification->value),
                'registrations as revision_count' => fn (Builder $q) => $q->where('status', RegistrationStatus::NeedsRevision->value),
                'registrations as confirmed_count' => fn ($q) => $q->where('status', RegistrationStatus::Confirmed->value),
                'registrations as active_registrations_count' => fn ($q) => $q->whereIn('status', Registration::activeStatusValues()),
            ]);

        if ($search !== '') {
            $eventsQuery->where('title', 'like', "%{$search}%");
        }

        // Metrik global organisasi
        $orgEventIds = $organization->events()->select('id');

        $totalPending = Registration::query()
            ->whereIn('event_id', $orgEventIds)
            ->where('status', RegistrationStatus::PendingVerification->value)
            ->count();

        $totalRevisions = Registration::query()
            ->whereIn('event_id', $orgEventIds)
            ->where('status', RegistrationStatus::NeedsRevision->value)
            ->count();

        $totalAwaiting = $totalPending + $totalRevisions;

        $totalVerifiedAmount = (int) Registration::query()
            ->whereIn('event_id', $orgEventIds)
            ->where('status', RegistrationStatus::Confirmed->value)
            ->sum('amount_due');

        $eventsWithQueueCount = $organization->events()
            ->whereHas('registrations', fn (Builder $q) => $q->whereIn('status', [
                RegistrationStatus::PendingVerification->value,
                RegistrationStatus::NeedsRevision->value,
            ]))
            ->count();

        $paidEventsCount = $organization->events()
            ->where('price', '>', 0)
            ->count();

        $totalEventsCount = $organization->events()->count();

        // Saring berdasarkan tab
        if ($tab === 'perlu-tindakan') {
            $eventsQuery->whereHas('registrations', fn (Builder $q) => $q->whereIn('status', [
                RegistrationStatus::PendingVerification->value,
                RegistrationStatus::NeedsRevision->value,
            ]));
        } elseif ($tab === 'berbayar') {
            $eventsQuery->where('price', '>', 0);
        }

        // Urutkan: acara dengan antrean verifikasi terbanyak ditaruh di paling atas
        $events = $eventsQuery
            ->orderByRaw('(SELECT COUNT(*) FROM registrations WHERE registrations.event_id = events.id AND registrations.status IN (?, ?)) DESC', [
                RegistrationStatus::PendingVerification->value,
                RegistrationStatus::NeedsRevision->value,
            ])
            ->latest('events.created_at')
            ->paginate(12)
            ->withQueryString();

        return view('panitia.verification.hub', [
            'organization' => $organization,
            'events' => $events,
            'tab' => $tab,
            'search' => $search,
            'totalPending' => $totalPending,
            'totalRevisions' => $totalRevisions,
            'totalAwaiting' => $totalAwaiting,
            'totalVerifiedAmount' => $totalVerifiedAmount,
            'eventsWithQueueCount' => $eventsWithQueueCount,
            'paidEventsCount' => $paidEventsCount,
            'totalEventsCount' => $totalEventsCount,
            'panelPendingVerifications' => $totalAwaiting,
            'panelVerificationHref' => route('organizer.verification.hub'),
        ]);
    }

    /**
     * Tampilkan antrean verifikasi pembayaran dua panel (F-26, docs/05-FEATURE-SPECS-B.md).
     *
     * Menampilkan daftar pendaftar berstatus pending_verification dan needs_revision (terlama dulu)
     * di panel kiri, serta pratinjau bukti bayar, nominal seharusnya, dan data peserta di panel kanan.
     */
    public function verification(Request $request, Event $event): View
    {
        Gate::authorize('viewRegistrants', $event);

        /** @var User $user */
        $user = $request->user();

        // Rute area /panitia hanya dapat diakses oleh admin atau superadmin
        if (! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            abort(403, 'Hanya panitia atau superadmin yang dapat mengakses rute ini.');
        }

        $event->loadMissing('organization');

        $search = trim((string) $request->input('q', ''));

        // Ambil seluruh antrean verifikasi: pending_verification & needs_revision, terlama dulu (F-26)
        $queueQuery = $event->registrations()
            ->awaitingVerification()
            ->with(['user.studyProgram.faculty', 'statusLogs.actor', 'event'])
            ->orderBy('registrations.created_at', 'asc')
            ->orderBy('registrations.id', 'asc');

        if ($search !== '') {
            $queueQuery->where(function (Builder $q) use ($search) {
                $q->whereHas('user', function (Builder $userQuery) use ($search) {
                    $userQuery->where(function (Builder $inner) use ($search) {
                        $inner->where('name', 'like', "%{$search}%")
                            ->orWhere('nim', 'like', "%{$search}%");
                    });
                })->orWhere('ticket_code', 'like', "%{$search}%");
            });
        }

        $queue = $queueQuery->get();

        // Deteksi checksum (hash) duplikat pada antrean secara massal (BR-22)
        $proofHashes = $queue->pluck('payment_proof_hash')->filter()->unique()->all();
        $duplicateHashes = [];

        if (! empty($proofHashes)) {
            $duplicateHashes = Registration::query()
                ->whereIn('payment_proof_hash', $proofHashes)
                ->groupBy('payment_proof_hash')
                ->havingRaw('COUNT(*) > 1')
                ->pluck('payment_proof_hash')
                ->flip()
                ->all();
        }

        // Tentukan pendaftaran yang sedang dipilih
        $selectedId = $request->input('selected');
        $selected = null;

        if ($selectedId !== null) {
            $selected = $queue->firstWhere('id', (int) $selectedId);
        }

        // Default ke item pertama di antrean bila tidak dispesifikasikan atau ID tidak ditemukan
        if (! $selected && $queue->isNotEmpty()) {
            $selected = $queue->first();
        }

        $currentIndex = 0;
        $prevItem = null;
        $nextItem = null;

        if ($selected) {
            $foundIndex = $queue->search(fn (Registration $item) => $item->id === $selected->id);
            if ($foundIndex !== false) {
                $currentIndex = (int) $foundIndex;
                $prevItem = $queue->get($currentIndex - 1);
                $nextItem = $queue->get($currentIndex + 1);
            }
        }

        // Data pendaftaran lain yang memakai hash bukti yang sama (BR-22)
        $duplicateProofRegistrations = collect();
        if ($selected && $selected->payment_proof_hash) {
            $duplicateProofRegistrations = Registration::query()
                ->with(['user', 'event'])
                ->where('payment_proof_hash', $selected->payment_proof_hash)
                ->where('id', '!=', $selected->id)
                ->get();
        }

        // Sidebar panel: badge antrean event ini & tautan Verifikasi mengarah kembali ke hub
        $panelPendingVerifications = $queue->count();
        $panelVerificationHref = route('organizer.verification.hub');

        return view('panitia.verification.index', [
            'event' => $event,
            'organization' => $event->organization,
            'panelPendingVerifications' => $panelPendingVerifications,
            'panelVerificationHref' => $panelVerificationHref,
            'queue' => $queue,
            'selected' => $selected,
            'currentIndex' => $currentIndex,
            'prevItem' => $prevItem,
            'nextItem' => $nextItem,
            'search' => $search,
            'duplicateHashes' => $duplicateHashes,
            'duplicateProofRegistrations' => $duplicateProofRegistrations,
        ]);
    }

    /**
     * Setujui pendaftaran peserta (Step 9.4, F-26, ARCH §7.5).
     */
    public function approve(
        Request $request,
        Registration $registration,
        ApproveRegistration $action
    ): RedirectResponse {
        Gate::authorize('verify', $registration);

        $registration->loadMissing('event');
        $event = $registration->event;
        $nextId = $request->input('next_registration_id');
        $returnTo = $request->input('return_to');

        try {
            /** @var User $actor */
            $actor = $request->user();
            $action->handle($registration, $actor);
        } catch (RegistrationException $e) {
            return redirect()
                ->route('organizer.verification.index', [$event, 'selected' => $registration->id])
                ->with('error', $e->getMessage());
        }

        if ($returnTo === 'peserta') {
            return redirect()
                ->route('organizer.registrations.index', $event)
                ->with('success', __('registration.flash.registration_approved'));
        }

        $redirectParams = ['event' => $event];
        if ($nextId && Registration::query()->whereKey($nextId)->where('event_id', $event->id)->awaitingVerification()->exists()) {
            $redirectParams['selected'] = $nextId;
        }

        return redirect()
            ->route('organizer.verification.index', $redirectParams)
            ->with('success', __('registration.flash.registration_approved'));
    }

    /**
     * Minta revisi bukti transfer peserta (Step 9.4, F-26, ARCH §7.5).
     */
    public function revise(
        RequestRevisionRequest $request,
        Registration $registration,
        RequestRevision $action
    ): RedirectResponse {
        Gate::authorize('verify', $registration);

        $registration->loadMissing('event');
        $event = $registration->event;
        $nextId = $request->input('next_registration_id');
        $returnTo = $request->input('return_to');

        try {
            /** @var User $actor */
            $actor = $request->user();
            $action->handle($registration, $actor, (string) $request->input('review_note'));
        } catch (RegistrationException $e) {
            return redirect()
                ->route('organizer.verification.index', [$event, 'selected' => $registration->id])
                ->with('error', $e->getMessage());
        }

        if ($returnTo === 'peserta') {
            return redirect()
                ->route('organizer.registrations.index', $event)
                ->with('success', __('registration.flash.registration_revision'));
        }

        $redirectParams = ['event' => $event];
        if ($nextId && Registration::query()->whereKey($nextId)->where('event_id', $event->id)->awaitingVerification()->exists()) {
            $redirectParams['selected'] = $nextId;
        }

        return redirect()
            ->route('organizer.verification.index', $redirectParams)
            ->with('success', __('registration.flash.registration_revision'));
    }

    /**
     * Tolak pendaftaran peserta (Step 9.4, F-26, ARCH §7.5, BR-11).
     */
    public function reject(
        RejectRegistrationRequest $request,
        Registration $registration,
        RejectRegistration $action
    ): RedirectResponse {
        Gate::authorize('verify', $registration);

        $registration->loadMissing('event');
        $event = $registration->event;
        $nextId = $request->input('next_registration_id');
        $returnTo = $request->input('return_to');

        try {
            /** @var User $actor */
            $actor = $request->user();
            $action->handle($registration, $actor, (string) $request->input('review_note'));
        } catch (RegistrationException $e) {
            return redirect()
                ->route('organizer.verification.index', [$event, 'selected' => $registration->id])
                ->with('error', $e->getMessage());
        }

        if ($returnTo === 'peserta') {
            return redirect()
                ->route('organizer.registrations.index', $event)
                ->with('success', __('registration.flash.registration_rejected'));
        }

        $redirectParams = ['event' => $event];
        if ($nextId && Registration::query()->whereKey($nextId)->where('event_id', $event->id)->awaitingVerification()->exists()) {
            $redirectParams['selected'] = $nextId;
        }

        return redirect()
            ->route('organizer.verification.index', $redirectParams)
            ->with('success', __('registration.flash.registration_rejected'));
    }

    /**
     * Tampilkan halaman meja check-in kehadiran digital acara (F-28, Step 9.8).
     */
    public function checkInList(Request $request, Event $event): View
    {
        Gate::authorize('viewRegistrants', $event);

        $event->loadMissing(['organization']);

        return view('panitia.registrations.checkin', [
            'event' => $event,
            'organization' => $event->organization,
        ]);
    }

    /**
     * Catat kehadiran (check-in) peserta (F-28, ARCH §10.4).
     */
    public function checkin(
        Request $request,
        Registration $registration,
        CheckInParticipant $action
    ): RedirectResponse {
        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $action->handle($registration, $actor);
            $time = $updated->checked_in_at ? $updated->checked_in_at->timezone('Asia/Jakarta')->format('H:i') : '';

            return back()->with('success', "Peserta {$updated->user->name} berhasil check-in pada pukul {$time} WIB.");
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Batalkan status kehadiran (uncheck-in) peserta (F-28).
     */
    public function uncheckin(
        Request $request,
        Registration $registration,
        CancelCheckIn $action
    ): RedirectResponse {
        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor);

            return back()->with('success', "Check-in untuk peserta {$registration->user->name} berhasil dibatalkan.");
        } catch (RegistrationException $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Setujui pendaftaran verifikasi secara massal (F-26 v1.5, Step 9.8).
     */
    public function bulkApprove(
        Request $request,
        Event $event,
        BulkApproveRegistrations $action
    ): RedirectResponse {
        Gate::authorize('viewRegistrants', $event);

        $selectedIds = (array) $request->input('registration_ids', []);

        if (empty($selectedIds)) {
            return redirect()
                ->route('organizer.verification.index', $event)
                ->with('error', 'Pilih minimal satu pendaftaran untuk disetujui sekaligus.');
        }

        /** @var User $actor */
        $actor = $request->user();

        $result = $action->handle($event, $selectedIds, $actor);

        $msg = sprintf(
            __('registration.flash.bulk_approved').'%2$s',
            $result['approved_count'],
            $result['skipped_count'] > 0 ? " ({$result['skipped_count']} dilewati karena status bukan pending)" : ''
        );

        return redirect()
            ->route('organizer.verification.index', $event)
            ->with('success', $msg);
    }
}
