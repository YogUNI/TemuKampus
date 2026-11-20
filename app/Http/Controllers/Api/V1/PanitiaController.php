<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UnpublishEvent;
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
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\RegistrantResource;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Panel panitia di aplikasi: ringkasan, verifikasi pembayaran, daftar peserta,
 * presensi, dan aksi publikasi acara.
 *
 * Semua aksi memakai action + gate yang SAMA dengan panel web
 * (`ApproveRegistration`, `RequestRevision`, `RejectRegistration`,
 * `CheckInParticipant`, `CancelCheckIn`, `BulkApproveRegistrations`,
 * `PublishEvent`, `UnpublishEvent`, `CancelEvent`). Tidak ada aturan bisnis
 * yang ditulis ulang di sini — kalau web mengizinkan/menolak sesuatu, aplikasi
 * berperilaku identik.
 */
class PanitiaController extends Controller
{
    /**
     * Acara yang dikelola pengguna ini.
     *
     * Superadmin melihat semua; panitia hanya organisasi tempat ia terdaftar
     * sebagai anggota (sama dengan `ScannerController::managedEvents`).
     */
    private function managedEventsQuery(User $user): Builder
    {
        $query = Event::query()->with('organization:id,name,slug,logo_path');

        if ($user->role !== Role::Superadmin) {
            $query->whereHas(
                'organization.members',
                fn (Builder $q) => $q->where('user_id', $user->id),
            );
        }

        return $query;
    }

    private function eventIdsFor(User $user): array
    {
        return $this->managedEventsQuery($user)->pluck('id')->all();
    }

    /**
     * GET /api/v1/panitia/dashboard
     */
    public function dashboard(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Sama dengan panel web: hanya panitia (admin) dan superadmin.
        abort_unless(
            in_array($user->role, [Role::Admin, Role::Superadmin], true),
            403,
            'Panel panitia hanya untuk penyelenggara acara.'
        );

        $eventIds = $this->eventIdsFor($user);

        $registrations = Registration::query()->whereIn('event_id', $eventIds);

        $pending = (clone $registrations)->whereIn('status', [
            RegistrationStatus::PendingVerification,
            RegistrationStatus::NeedsRevision,
        ])->count();

        $confirmed = (clone $registrations)->where('status', RegistrationStatus::Confirmed)->count();

        $attended = (clone $registrations)
            ->where('status', RegistrationStatus::Confirmed)
            ->whereNotNull('checked_in_at')
            ->count();

        $amount = (int) (clone $registrations)
            ->where('status', RegistrationStatus::Confirmed)
            ->sum('amount_due');

        return response()->json([
            'success' => true,
            'data' => [
                'events_total' => count($eventIds),
                'registrations_active' => (clone $registrations)->active()->count(),
                'pending_verification' => $pending,
                'confirmed' => $confirmed,
                'attended' => $attended,
                'confirmed_amount' => $amount,
                'attendance_rate' => $confirmed > 0 ? round(($attended / $confirmed) * 100, 1) : 0.0,
            ],
        ]);
    }

    /**
     * GET /api/v1/panitia/events/{event}/registrations
     *
     * Filter: `tab` (menunggu|terkonfirmasi|hadir|semua) dan `q` (nama/NIM/kode).
     */
    public function registrations(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('viewRegistrants', $event);

        $tab = (string) $request->query('tab', 'menunggu');
        $search = trim((string) $request->query('q', ''));

        $query = Registration::query()
            ->where('event_id', $event->id)
            ->with(['user:id,name,nim,email,phone,avatar_path,study_program_id', 'user.studyProgram:id,name']);

        match ($tab) {
            'menunggu' => $query->whereIn('status', [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
            ]),
            'terkonfirmasi' => $query->where('status', RegistrationStatus::Confirmed),
            'hadir' => $query->whereNotNull('checked_in_at'),
            default => null,
        };

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('ticket_code', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $u) => $u
                        ->where('name', 'like', "%{$search}%")
                        ->orWhere('nim', 'like', "%{$search}%"));
            });
        }

        $rows = $query->orderByDesc('created_at')->limit(200)->get();

        $counts = [
            'menunggu' => Registration::query()->where('event_id', $event->id)->whereIn('status', [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
            ])->count(),
            'terkonfirmasi' => Registration::query()->where('event_id', $event->id)
                ->where('status', RegistrationStatus::Confirmed)->count(),
            'hadir' => Registration::query()->where('event_id', $event->id)
                ->whereNotNull('checked_in_at')->count(),
        ];

        return response()->json([
            'success' => true,
            'data' => RegistrantResource::collection($rows)->resolve(),
            'meta' => [
                'tab' => $tab,
                'query' => $search,
                'counts' => $counts,
                'total' => count($rows),
            ],
        ]);
    }

    /**
     * GET /api/v1/panitia/registrations/{registration}/proof
     */
    public function proof(Request $request, Registration $registration, ProofStorage $storage): StreamedResponse|JsonResponse
    {
        Gate::authorize('verify', $registration);

        if (! $registration->payment_proof_path || ! $storage->exists($registration->payment_proof_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Peserta belum mengunggah bukti transfer.',
            ], 404);
        }

        return $storage->response($registration->payment_proof_path);
    }

    /**
     * POST /api/v1/panitia/registrations/{registration}/approve
     */
    public function approve(Request $request, Registration $registration, ApproveRegistration $action): JsonResponse
    {
        Gate::authorize('verify', $registration);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor);
        } catch (RegistrationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran disetujui. Tiket peserta sudah aktif.',
            'data' => (new RegistrantResource($registration->fresh()))->resolve(),
        ]);
    }

    /**
     * POST /api/v1/panitia/registrations/{registration}/revise
     */
    public function revise(Request $request, Registration $registration, RequestRevision $action): JsonResponse
    {
        Gate::authorize('verify', $registration);

        $data = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor, (string) $data['review_note']);
        } catch (RegistrationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Permintaan revisi dikirim ke peserta.',
            'data' => (new RegistrantResource($registration->fresh()))->resolve(),
        ]);
    }

    /**
     * POST /api/v1/panitia/registrations/{registration}/reject
     */
    public function reject(Request $request, Registration $registration, RejectRegistration $action): JsonResponse
    {
        Gate::authorize('verify', $registration);

        $data = $request->validate([
            'review_note' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor, (string) $data['review_note']);
        } catch (RegistrationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pendaftaran ditolak dan peserta dikabari.',
            'data' => (new RegistrantResource($registration->fresh()))->resolve(),
        ]);
    }

    /**
     * POST /api/v1/panitia/registrations/{registration}/check-in
     */
    public function checkIn(Request $request, Registration $registration, CheckInParticipant $action): JsonResponse
    {
        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor);
        } catch (RegistrationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Kehadiran dicatat.',
            'data' => (new RegistrantResource($registration->fresh()))->resolve(),
        ]);
    }

    /**
     * DELETE /api/v1/panitia/registrations/{registration}/check-in
     */
    public function checkOut(Request $request, Registration $registration, CancelCheckIn $action): JsonResponse
    {
        Gate::authorize('checkin', $registration);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($registration, $actor);
        } catch (RegistrationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Check-in dibatalkan.',
            'data' => (new RegistrantResource($registration->fresh()))->resolve(),
        ]);
    }

    /**
     * POST /api/v1/panitia/events/{event}/registrations/bulk-approve
     */
    public function bulkApprove(Request $request, Event $event, BulkApproveRegistrations $action): JsonResponse
    {
        Gate::authorize('viewRegistrants', $event);

        $data = $request->validate([
            'registration_ids' => ['required', 'array', 'min:1'],
            'registration_ids.*' => ['integer'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $result = $action->handle($event, $data['registration_ids'], $actor);

        return response()->json([
            'success' => true,
            'message' => sprintf(
                '%d pendaftaran disetujui%s.',
                $result['approved_count'],
                $result['skipped_count'] > 0 ? ", {$result['skipped_count']} dilewati" : ''
            ),
            'data' => $result,
        ]);
    }

    /**
     * POST /api/v1/panitia/events/{event}/publish
     */
    public function publish(Request $request, Event $event, PublishEvent $action): JsonResponse
    {
        Gate::authorize('publish', $event);

        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $event);

        return response()->json([
            'success' => true,
            'message' => 'Acara dipublikasikan.',
        ]);
    }

    /**
     * POST /api/v1/panitia/events/{event}/unpublish
     */
    public function unpublish(Request $request, Event $event, UnpublishEvent $action): JsonResponse
    {
        Gate::authorize('publish', $event);

        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $event);

        return response()->json([
            'success' => true,
            'message' => 'Acara dikembalikan ke draf.',
        ]);
    }

    /**
     * POST /api/v1/panitia/events/{event}/cancel
     */
    public function cancel(Request $request, Event $event, CancelEvent $action): JsonResponse
    {
        Gate::authorize('cancel', $event);

        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $action->handle($user, $event, (string) $data['cancellation_reason']);

        return response()->json([
            'success' => true,
            'message' => 'Acara dibatalkan dan peserta dikabari.',
        ]);
    }

    /**
     * GET /api/v1/panitia/events/{event}/export-csv
     */
    public function exportCsv(Request $request, Event $event, ExportRegistrationsCsv $action): StreamedResponse
    {
        Gate::authorize('exportSheet', $event);

        return $action->handle($event, $request->query());
    }

    /**
     * GET /api/v1/panitia/events/{event}/attendance-sheet
     */
    public function attendanceSheet(Request $request, Event $event, AttendanceSheet $action): Response
    {
        Gate::authorize('exportSheet', $event);

        return $action->forEvent($event, $request->query())
            ->download("daftar-hadir-{$event->slug}.pdf");
    }
}
