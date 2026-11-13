<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Registration\CheckInParticipant;
use App\Enums\Role;
use App\Exceptions\RegistrationException;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Scanner pintu & presensi panitia untuk aplikasi mobile.
 *
 * Check-in memakai `CheckInParticipant` — action yang sama dengan tombol
 * presensi di panel panitia web, termasuk penguncian baris, larangan dobel
 * check-in, dan pencatatan log transisi.
 */
class ScannerController extends Controller
{
    /**
     * GET /api/v1/panitia/events (alias: /api/v1/organizer/events)
     *
     * Acara yang boleh dipindai pengguna ini, beserta ringkasan kehadiran.
     */
    public function managedEvents(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $query = Event::query()
            ->with('organization:id,name,slug,logo_path')
            ->withCount([
                'registrations as registered_count' => fn (Builder $q) => $q->active(),
                'registrations as attended_count' => fn (Builder $q) => $q->whereNotNull('checked_in_at'),
            ])
            ->orderByDesc('start_at');

        if ($user->role !== Role::Superadmin) {
            $query->whereHas(
                'organization.members',
                fn (Builder $q) => $q->where('user_id', $user->id),
            );
        }

        $events = $query->limit(50)->get();

        return response()->json([
            'success' => true,
            'data' => $events->map(fn (Event $event): array => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'location' => $event->location_name,
                'start_at' => $event->start_at?->toIso8601String(),
                'end_at' => $event->end_at?->toIso8601String(),
                'total_quota' => $event->quota,
                'registered_count' => (int) $event->registered_count,
                'attended_count' => (int) $event->attended_count,
                'organization_name' => $event->organization?->name,
            ])->values()->all(),
        ]);
    }

    /**
     * POST /api/v1/panitia/check-in/scan (alias: /api/v1/organizer/events/{id}/scan)
     */
    public function scan(Request $request, CheckInParticipant $action, ?Event $event = null): JsonResponse
    {
        $validated = $request->validate([
            'event_id' => [$event === null ? 'required' : 'nullable', 'integer', 'exists:events,id'],
            'ticket_code' => ['required', 'string', 'max:16'],
        ]);

        $event ??= Event::query()->findOrFail((int) $validated['event_id']);
        Gate::authorize('viewRegistrants', $event);

        $code = strtoupper(trim((string) $validated['ticket_code']));

        $registration = Registration::query()
            ->with(['user.studyProgram', 'event'])
            ->where('event_id', $event->id)
            ->where('ticket_code', $code)
            ->first();

        if ($registration === null) {
            return $this->scanResponse(
                status: 'INVALID_TICKET',
                message: "Kode tiket \"{$code}\" tidak terdaftar pada acara ini.",
            );
        }

        return $this->performCheckIn($registration, $request, $action);
    }

    /**
     * POST /api/v1/panitia/check-in/manual (alias: /api/v1/organizer/events/{id}/manual-checkin)
     *
     * Presensi manual dengan NIM atau nama peserta.
     */
    public function manual(Request $request, CheckInParticipant $action, ?Event $event = null): JsonResponse
    {
        $validated = $request->validate([
            'event_id' => [$event === null ? 'required' : 'nullable', 'integer', 'exists:events,id'],
            'query' => ['required', 'string', 'max:80'],
        ]);

        $event ??= Event::query()->findOrFail((int) $validated['event_id']);
        Gate::authorize('viewRegistrants', $event);

        $term = trim((string) $validated['query']);

        $registration = Registration::query()
            ->with(['user.studyProgram', 'event'])
            ->where('event_id', $event->id)
            ->whereHas('user', function (Builder $query) use ($term): void {
                $query->where('nim', $term)
                    ->orWhere('name', 'like', '%'.$term.'%');
            })
            ->orderBy('id')
            ->first();

        if ($registration === null) {
            return $this->scanResponse(
                status: 'INVALID_TICKET',
                message: "Peserta dengan NIM / Nama \"{$term}\" tidak ditemukan pada acara ini.",
            );
        }

        return $this->performCheckIn($registration, $request, $action);
    }

    /**
     * GET /api/v1/organizer/events/{event}/attendance
     */
    public function attendance(Event $event): JsonResponse
    {
        Gate::authorize('viewRegistrants', $event);

        $registered = $event->registrations()->active()->count();
        $attended = $event->registrations()->whereNotNull('checked_in_at')->count();
        $notAttended = max(0, $registered - $attended);

        return response()->json([
            'success' => true,
            'data' => [
                'event_id' => $event->id,
                'title' => $event->title,
                'total_quota' => $event->quota,
                'registered_count' => $registered,
                'attended_count' => $attended,
                'not_attended_count' => $notAttended,
                'attendance_rate' => $registered > 0
                    ? round(($attended / $registered) * 100, 1)
                    : 0.0,
            ],
        ]);
    }

    /**
     * Jalankan check-in dan terjemahkan hasil/exception ke status yang dikenal app.
     */
    private function performCheckIn(
        Registration $registration,
        Request $request,
        CheckInParticipant $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        try {
            $updated = $action->handle($registration, $actor);

            return $this->scanResponse(
                status: 'SUCCESS',
                message: "Peserta {$updated->user?->name} berhasil check-in.",
                registration: $updated,
            );
        } catch (RegistrationException $e) {
            $status = match ($e->getErrorCode()) {
                'ALREADY_CHECKED_IN' => 'ALREADY_CHECKED_IN',
                default => 'INVALID_TICKET',
            };

            return $this->scanResponse(
                status: $status,
                message: $e->getMessage(),
                registration: $registration->fresh(['user.studyProgram', 'event']),
            );
        }
    }

    /**
     * Bentuk respons pemindaian yang dibaca `CheckInResultModel.fromJson`.
     */
    private function scanResponse(
        string $status,
        string $message,
        ?Registration $registration = null,
    ): JsonResponse {
        $data = null;

        if ($registration !== null) {
            $data = [
                'ticket_code' => $registration->ticket_code,
                'checked_in_at' => $registration->checked_in_at?->toIso8601String(),
                'first_checked_in_at' => $registration->checked_in_at?->toIso8601String(),
                'participant' => [
                    'name' => $registration->user?->name ?? 'Peserta',
                    'nim' => $registration->user?->nim,
                    'study_program' => $registration->user?->studyProgram?->name,
                    'cohort_year' => $registration->user?->cohort_year,
                ],
            ];
        }

        return response()->json([
            'status' => $status,
            'message' => $message,
            'data' => $data,
        ]);
    }
}
