<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\CreateEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UnpublishEvent;
use App\Actions\Events\UpdateEvent;
use App\Actions\Organization\UpdateOrganizationProfile;
use App\Actions\Registration\ApproveRegistration;
use App\Actions\Registration\AttendanceSheet;
use App\Actions\Registration\BulkApproveRegistrations;
use App\Actions\Registration\CancelCheckIn;
use App\Actions\Registration\CheckInParticipant;
use App\Actions\Registration\ExportRegistrationsCsv;
use App\Actions\Registration\RejectRegistration;
use App\Actions\Registration\RequestRevision;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Exceptions\RegistrationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panitia\StoreEventRequest;
use App\Http\Requests\Panitia\UpdateEventRequest;
use App\Http\Resources\Api\V1\RegistrantResource;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

    /**
     * GET /api/v1/panitia/events/meta
     *
     * Master data kategori, fakultas, dan program studi untuk formulir buat/ubah acara.
     */
    public function meta(): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
                'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
                'study_programs' => StudyProgram::query()->orderBy('name')->get(['id', 'name', 'faculty_id']),
            ],
        ]);
    }

    /**
     * GET /api/v1/panitia/events/{event}
     *
     * Detail acara panitia untuk formulir ubah acara.
     */
    public function showEvent(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('update', $event);

        $event->load(['category', 'faculties:id,name', 'studyPrograms:id,name', 'organization:id,name,slug,logo_path']);

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $event->id,
                'title' => $event->title,
                'slug' => $event->slug,
                'category_id' => $event->category_id,
                'category_name' => $event->category?->name,
                'summary' => $event->summary,
                'description' => $event->description,
                'format' => $event->format->value,
                'location_name' => $event->location_name,
                'location_address' => $event->location_address,
                'online_url' => $event->online_url,
                'start_at' => $event->start_at?->toIso8601String(),
                'end_at' => $event->end_at?->toIso8601String(),
                'registration_open_at' => $event->registration_open_at?->toIso8601String(),
                'registration_close_at' => $event->registration_close_at?->toIso8601String(),
                'quota' => $event->quota,
                'is_paid' => (bool) $event->is_paid,
                'price' => $event->price,
                'use_unique_code' => (bool) $event->use_unique_code,
                'payment_bank_name' => $event->payment_bank_name,
                'payment_account_number' => $event->payment_account_number,
                'payment_account_name' => $event->payment_account_name,
                'payment_instructions' => $event->payment_instructions,
                'payment_qris_url' => $event->payment_qris_path ? url('storage/'.$event->payment_qris_path) : null,
                'skp_points' => $event->skp_points,
                'certificate_provided' => (bool) $event->certificate_provided,
                'audience' => $event->audience->value,
                'cohort_min' => $event->cohort_min,
                'cohort_max' => $event->cohort_max,
                'wa_group_link' => $event->wa_group_link,
                'poster_url' => $event->poster_path ? url('storage/'.$event->poster_path) : null,
                'status' => $event->status->value,
                'active_registrations_count' => $event->registrations()->active()->count(),
                'faculty_ids' => $event->faculties->pluck('id')->all(),
                'study_program_ids' => $event->studyPrograms->pluck('id')->all(),
            ],
        ]);
    }

    /**
     * POST /api/v1/panitia/events
     *
     * Buat acara baru (draf atau langsung publikasikan).
     */
    public function storeEvent(StoreEventRequest $request, CreateEvent $createEvent): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        /** @var Organization|null $organization */
        $organization = $user->activeOrganization();

        abort_unless($organization instanceof Organization, 403, 'Organisasi tidak ditemukan.');

        $event = $createEvent->handle($user, $organization, $request->validated());

        if ($request->boolean('publish_now')) {
            app(PublishEvent::class)->handle($event);
            $event->refresh();
        }

        return response()->json([
            'status' => 'success',
            'message' => $request->boolean('publish_now')
                ? 'Acara berhasil dibuat dan dipublikasikan.'
                : 'Draf acara berhasil disimpan.',
            'data' => [
                'id' => $event->id,
                'slug' => $event->slug,
                'title' => $event->title,
                'status' => $event->status->value,
            ],
        ], 201);
    }

    /**
     * POST /api/v1/panitia/events/{event}
     *
     * Perbarui data acara (draf atau acara aktif).
     */
    public function updateEvent(UpdateEventRequest $request, Event $event, UpdateEvent $updateEvent): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updated = $updateEvent->handle($user, $event, $request->validated());

        if ($request->boolean('publish_now') && $updated->status === EventStatus::Draft) {
            app(PublishEvent::class)->handle($updated);
            $updated->refresh();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Acara berhasil diperbarui.',
            'data' => [
                'id' => $updated->id,
                'slug' => $updated->slug,
                'title' => $updated->title,
                'status' => $updated->status->value,
            ],
        ]);
    }

    /**
     * GET /api/v1/panitia/organization
     *
     * Profil organisasi aktif panitia yang sedang login.
     */
    public function organization(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $org = $user->activeOrganization();

        abort_unless($org instanceof Organization, 404, 'Organisasi tidak ditemukan.');

        $org->load(['faculty:id,name', 'studyProgram:id,name']);

        $isOwner = $user->role === Role::Superadmin ||
            $org->members()->where('user_id', $user->id)->where('role', OrganizationRole::Owner)->exists();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'description' => $org->description,
                'email' => $org->contact_email ?? $org->email,
                'instagram' => $org->instagram,
                'logo_url' => $org->logo_path ? url('storage/'.$org->logo_path) : null,
                'status' => $org->status->value,
                'faculty' => $org->faculty?->name,
                'study_program' => $org->studyProgram?->name,
                'members_count' => $org->members()->count(),
                'events_count' => $org->events()->count(),
                'is_owner' => $isOwner,
            ],
        ]);
    }

    /**
     * POST /api/v1/panitia/organization
     *
     * Perbarui profil organisasi (nama, deskripsi, instagram, email, logo).
     */
    public function updateOrganization(Request $request, UpdateOrganizationProfile $updater): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $org = $user->activeOrganization();

        abort_unless($org instanceof Organization, 404, 'Organisasi tidak ditemukan.');
        Gate::authorize('update', $org);

        $instagram = $request->input('instagram');
        if (is_string($instagram)) {
            $trimmed = trim($instagram);
            $request->merge(['instagram' => $trimmed !== '' ? ltrim($trimmed, '@') : null]);
        }

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'min:3',
                'max:150',
                Rule::unique('organizations', 'name')->ignore($org->id),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'instagram' => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'logo' => [
                'nullable',
                'image',
                'mimes:jpeg,png,webp',
                'max:1024',
            ],
        ], [
            'name.required' => 'Nama organisasi wajib diisi.',
            'name.min' => 'Nama organisasi minimal 3 karakter.',
            'name.max' => 'Nama organisasi maksimal 150 karakter.',
            'name.unique' => 'Nama organisasi sudah digunakan oleh organisasi lain.',
            'description.max' => 'Deskripsi organisasi maksimal 1.000 karakter.',
            'instagram.regex' => 'Format akun Instagram tidak valid (gunakan huruf, angka, titik, atau garis bawah tanpa tanda @).',
            'contact_email.email' => 'Format email kontak tidak valid.',
            'logo.image' => 'Berkas logo harus berupa gambar.',
            'logo.mimes' => 'Format berkas logo harus berupa JPG, PNG, atau WebP.',
            'logo.max' => 'Ukuran berkas logo maksimal 1 MB.',
        ]);

        $updater->handle($org, $validated, $request->file('logo'));
        $org->refresh();

        return response()->json([
            'status' => 'success',
            'message' => 'Profil organisasi berhasil diperbarui.',
            'data' => [
                'id' => $org->id,
                'name' => $org->name,
                'slug' => $org->slug,
                'description' => $org->description,
                'email' => $org->contact_email ?? $org->email,
                'instagram' => $org->instagram,
                'logo_url' => $org->logo_path ? url('storage/'.$org->logo_path) : null,
            ],
        ]);
    }

    /**
     * GET /api/v1/panitia/organization/members
     *
     * Daftar anggota / staf organisasi aktif.
     */
    public function members(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $org = $user->activeOrganization();

        abort_unless($org instanceof Organization, 404, 'Organisasi tidak ditemukan.');

        $members = $org->members()
            ->with(['user'])
            ->orderBy('organization_members.role')
            ->orderBy('organization_members.created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $members->map(fn ($m) => [
                'id' => $m->id,
                'user_id' => $m->user_id,
                'name' => $m->user?->name,
                'email' => $m->user?->email,
                'role' => $m->role->value,
                'role_label' => $m->role === OrganizationRole::Owner ? 'Ketua / Pemilik' : 'Staf Panitia',
                'avatar_url' => $m->user?->avatar_path ? url('storage/'.$m->user->avatar_path) : null,
                'joined_at' => $m->created_at?->toIso8601String(),
            ]),
        ]);
    }

    /**
     * POST /api/v1/panitia/organization/members
     *
     * Undang staf baru lewat email terdaftar.
     */
    public function inviteMember(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $org = $user->activeOrganization();

        abort_unless($org instanceof Organization, 404, 'Organisasi tidak ditemukan.');
        Gate::authorize('update', $org);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Email anggota wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $target = User::query()->where('email', $validated['email'])->first();

        if ($target === null) {
            throw ValidationException::withMessages(['email' => 'Tidak ada akun terdaftar dengan email tersebut.']);
        }

        if ($target->role === Role::Superadmin) {
            throw ValidationException::withMessages(['email' => 'Superadmin tidak bisa dijadikan anggota organisasi.']);
        }

        if (! $target->isActive()) {
            throw ValidationException::withMessages(['email' => 'Akun tersebut sedang ditangguhkan.']);
        }

        $exists = OrganizationMember::query()
            ->where('organization_id', $org->id)
            ->where('user_id', $target->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['email' => 'Pengguna tersebut sudah menjadi anggota organisasi ini.']);
        }

        DB::transaction(function () use ($org, $target): void {
            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id' => $target->id,
                'role' => OrganizationRole::Staff,
            ]);

            if ($target->role === Role::User) {
                $target->forceFill(['role' => Role::Admin])->save();
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => "Anggota {$target->name} berhasil ditambahkan.",
        ], 201);
    }

    /**
     * DELETE /api/v1/panitia/organization/members/{user}
     *
     * Hapus staf dari organisasi.
     */
    public function removeMember(Request $request, User $user): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $org = $actor->activeOrganization();

        abort_unless($org instanceof Organization, 404, 'Organisasi tidak ditemukan.');
        Gate::authorize('update', $org);

        if ($actor->id === $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat menghapus akun Anda sendiri dari organisasi.',
            ], 422);
        }

        $member = OrganizationMember::query()
            ->where('organization_id', $org->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $member) {
            return response()->json([
                'status' => 'error',
                'message' => 'Pengguna tersebut bukan anggota organisasi ini.',
            ], 404);
        }

        if ($member->getAttribute('role') === OrganizationRole::Owner) {
            return response()->json([
                'status' => 'error',
                'message' => 'Owner tidak dapat dihapus lewat alur ini.',
            ], 422);
        }

        DB::transaction(function () use ($member, $user): void {
            $member->delete();

            if ($user->role === Role::Admin && $user->organizations()->count() === 0) {
                $user->forceFill(['role' => Role::User])->save();
            }
        });

        return response()->json([
            'status' => 'success',
            'message' => "Anggota {$user->name} berhasil dihapus dari organisasi.",
        ]);
    }
}
