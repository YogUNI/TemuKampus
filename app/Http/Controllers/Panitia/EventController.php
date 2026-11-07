<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\Events\CancelEvent;
use App\Actions\Events\CreateEvent;
use App\Actions\Events\DeleteEvent;
use App\Actions\Events\PublishEvent;
use App\Actions\Events\UnpublishEvent;
use App\Actions\Events\UpdateEvent;
use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Http\Requests\Panitia\CancelEventRequest;
use App\Http\Requests\Panitia\StoreEventRequest;
use App\Http\Requests\Panitia\UpdateEventRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\EventPublishValidator;
use App\Support\EligibilitySummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Manajemen event panitia (F-10, F-14, F-24).
 *
 * Menyiapkan dashboard daftar event (index), wizard pembuatan & perubahan (create/edit),
 * pratinjau publikasi (preview), serta aksi transisi siklus event (publish/unpublish/cancel/destroy).
 */
class EventController
{
    /**
     * Tampilkan daftar acara organisasi aktif dengan pencarian, filter, dan paginasi (F-24).
     */
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        Gate::authorize('viewAny', Event::class);

        $organization = $user->activeOrganization();

        if (! $organization instanceof Organization) {
            return view('panitia.events.no-organization');
        }

        $search = trim((string) $request->input('q', ''));
        $status = (string) $request->input('status', 'semua');
        $format = (string) $request->input('format', 'semua');

        $eventsQuery = $organization->events()
            ->with('category')
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->active(),
                'registrations as pending_verification_count' => fn ($q) => $q->whereIn('status', [
                    RegistrationStatus::PendingVerification,
                    RegistrationStatus::NeedsRevision,
                ]),
            ]);

        if ($search !== '') {
            $eventsQuery->where('title', 'like', "%{$search}%");
        }

        if ($status === 'draft') {
            $eventsQuery->where('status', EventStatus::Draft);
        } elseif ($status === 'published') {
            $eventsQuery->where('status', EventStatus::Published)->whereNull('hidden_at');
        } elseif ($status === 'cancelled') {
            $eventsQuery->where('status', EventStatus::Cancelled);
        } elseif ($status === 'hidden') {
            $eventsQuery->whereNotNull('hidden_at');
        }

        if (in_array($format, ['offline', 'online', 'hybrid'], true)) {
            $eventsQuery->where('format', $format);
        }

        $events = $eventsQuery->latest('created_at')->paginate(15)->withQueryString();

        // Hitung ringkasan status untuk tab filter cepat
        $allOrgEvents = $organization->events()->select(['status', 'hidden_at'])->get();
        $counts = [
            'total' => $allOrgEvents->count(),
            'draft' => $allOrgEvents->where('status', EventStatus::Draft)->count(),
            'published' => $allOrgEvents->where('status', EventStatus::Published)->whereNull('hidden_at')->count(),
            'cancelled' => $allOrgEvents->where('status', EventStatus::Cancelled)->count(),
            'hidden' => $allOrgEvents->whereNotNull('hidden_at')->count(),
        ];

        $userOrganizations = $user->organizations()
            ->where('organizations.status', OrganizationStatus::Active)
            ->orderBy('name')
            ->get();

        $panelPendingVerifications = (int) Registration::query()
            ->whereIn('event_id', $organization->events()->select('id'))
            ->awaitingVerification()
            ->count();

        $queueEvent = $events->first(fn (Event $event) => (int) $event->getAttribute('pending_verification_count') > 0);
        $panelVerificationHref = $queueEvent instanceof Event
            ? route('organizer.verification.index', $queueEvent)
            : route('organizer.verification.hub');

        return view('panitia.events.index', [
            'organization' => $organization,
            'events' => $events,
            'search' => $search,
            'status' => $status,
            'format' => $format,
            'counts' => $counts,
            'userOrganizations' => $userOrganizations,
            'panelPendingVerifications' => $panelPendingVerifications,
            'panelVerificationHref' => $panelVerificationHref,
        ]);
    }

    public function create(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        // Organisasi aktif dari sesi pengguna (F-09, FR-ORG-009).
        $organization = $user->activeOrganization();

        if (! $organization instanceof Organization) {
            return view('panitia.events.no-organization');
        }

        Gate::authorize('create', [Event::class, $organization]);

        return view('panitia.events.create', [
            'organization' => $organization,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'programs' => StudyProgram::query()
                ->with('faculty:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'faculty_id']),
            'initial' => [
                'audience' => 'umb_only',
                'format' => 'offline',
                'is_paid' => false,
                'use_unique_code' => true,
            ],
        ]);
    }

    public function store(StoreEventRequest $request, CreateEvent $createEvent): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        /** @var Organization $organization */
        $organization = $user->activeOrganization();

        $event = $createEvent->handle($user, $organization, $request->validated());

        if ($request->boolean('publish_now')) {
            return redirect()
                ->route('organizer.events.preview', $event)
                ->with('status', __('event.wizard.saved_then_preview'));
        }

        return redirect()
            ->route('organizer.events.edit', $event)
            ->with('status', 'Draf acara berhasil disimpan.');
    }

    public function edit(Request $request, Event $event): View
    {
        Gate::authorize('update', $event);

        /** @var User $user */
        $user = $request->user();

        // Pastikan organisasi aktif pengguna sinkron dengan organisasi acara
        if ($request->session()->get('active_organization_id') !== $event->organization_id) {
            $request->session()->put('active_organization_id', $event->organization_id);
        }

        $event->load(['category', 'faculties', 'studyPrograms', 'organization']);
        $organization = $event->organization;

        $initial = [
            'title' => $event->title,
            'slug' => $event->slug,
            'slugTouched' => true,
            'category' => (string) $event->category_id,
            'summary' => $event->summary ?? '',
            'description' => $event->description ?? '',
            'posterUrl' => $event->posterUrl(),
            'posterName' => $event->poster_path ? basename($event->poster_path) : '',
            'format' => $event->format->value,
            'location_name' => $event->location_name ?? '',
            'location_address' => $event->location_address ?? '',
            'online_url' => $event->online_url ?? '',
            'start_at' => $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '',
            'end_at' => $event->end_at ? $event->end_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '',
            'registration_open_at' => $event->registration_open_at ? $event->registration_open_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '',
            'registration_close_at' => $event->registration_close_at ? $event->registration_close_at->timezone('Asia/Jakarta')->format('Y-m-d\TH:i') : '',
            'audience' => $event->audience->value,
            'faculties' => $event->faculties->pluck('name')->all(),
            'faculty_ids' => $event->faculties->pluck('id')->all(),
            'programs' => $event->studyPrograms->pluck('name')->all(),
            'program_ids' => $event->studyPrograms->pluck('id')->all(),
            'cohort_min' => $event->cohort_min !== null ? (string) $event->cohort_min : '',
            'cohort_max' => $event->cohort_max !== null ? (string) $event->cohort_max : '',
            'quota' => $event->quota !== null ? (string) $event->quota : '',
            'skp_points' => $event->skp_points !== null ? (string) $event->skp_points : '',
            'certificate_provided' => (bool) $event->certificate_provided,
            'wa_group_link' => $event->wa_group_link ?? '',
            'is_paid' => $event->is_paid ? 1 : 0,
            'price' => $event->is_paid ? (string) $event->price : '',
            'use_unique_code' => (bool) $event->use_unique_code,
            'payment_bank_name' => $event->payment_bank_name ?? '',
            'payment_account_number' => $event->payment_account_number ?? '',
            'payment_account_name' => $event->payment_account_name ?? '',
            'payment_instructions' => $event->payment_instructions ?? '',
            'qrisName' => $event->payment_qris_path ? basename($event->payment_qris_path) : '',
            'qrisUrl' => $event->qrisUrl(),
            'is_published' => $event->wasEverPublished(),
            'active_registrations_count' => $event->registrations()->active()->count(),
            'has_active_registrations' => $event->registrations()->active()->count() > 0,
        ];

        return view('panitia.events.edit', [
            'event' => $event,
            'organization' => $organization,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name', 'slug']),
            'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name']),
            'programs' => StudyProgram::query()
                ->with('faculty:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'faculty_id']),
            'initial' => $initial,
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event, UpdateEvent $updateEvent): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updateEvent->handle($user, $event, $request->validated());

        if ($request->boolean('publish_now')) {
            return redirect()
                ->route('organizer.events.preview', $event)
                ->with('status', __('event.wizard.saved_then_preview'));
        }

        return redirect()
            ->route('organizer.events.edit', $event)
            ->with('status', 'Draf acara berhasil diperbarui.');
    }

    /**
     * Halaman pratinjau acara sebelum dipublikasikan (F-14).
     */
    public function preview(Request $request, Event $event, EventPublishValidator $validator): View
    {
        Gate::authorize('preview', $event);

        $event->load(['organization.faculty', 'category', 'faculties', 'studyPrograms'])
            ->loadCount(['registrations as registrations_count' => fn ($query) => $query->active()]);

        $checklist = $validator->checklist($event);
        $canPublish = $validator->passes($event);
        $activeRegistrationsCount = $event->registrations()->active()->count();

        return view('panitia.events.preview', [
            'event' => $event,
            'organization' => $event->organization,
            'checklist' => $checklist,
            'canPublish' => $canPublish,
            'activeRegistrationsCount' => $activeRegistrationsCount,
            'eligibility' => EligibilitySummary::for($event),
            'posterUrl' => $event->posterUrl(),
            'qrisUrl' => $event->qrisUrl(),
        ]);
    }

    /**
     * Publikasikan acara (F-14, BR-15, BR-19, BR-21, BR-31).
     */
    public function publish(Request $request, Event $event, PublishEvent $publishEvent): RedirectResponse
    {
        Gate::authorize('publish', $event);

        /** @var User $user */
        $user = $request->user();

        $publishEvent->handle($user, $event);

        return redirect()
            ->route('organizer.events.preview', $event)
            ->with('status', 'Dipublikasikan. Bagikan link-nya ke temanmu.');
    }

    /**
     * Kembalikan acara ke draf (F-14, BR-28).
     */
    public function unpublish(Request $request, Event $event, UnpublishEvent $unpublishEvent): RedirectResponse
    {
        Gate::authorize('unpublish', $event);

        /** @var User $user */
        $user = $request->user();

        $unpublishEvent->handle($user, $event);

        return redirect()
            ->route('organizer.events.edit', $event)
            ->with('status', 'Publikasi acara dibatalkan. Acara kembali menjadi draf.');
    }

    /**
     * Batalkan acara dan kirim email notifikasi ke seluruh peserta aktif (F-14).
     */
    public function cancel(CancelEventRequest $request, Event $event, CancelEvent $cancelEvent): RedirectResponse
    {
        Gate::authorize('cancel', $event);

        /** @var User $user */
        $user = $request->user();

        $cancelEvent->handle($user, $event, (string) $request->validated('cancellation_reason'));

        return redirect()
            ->route('organizer.events.preview', $event)
            ->with('status', 'Event dibatalkan. Peserta dikabari lewat email.');
    }

    /**
     * Hapus acara draf yang belum memiliki pendaftaran (F-14, FR-EVT-008).
     */
    public function destroy(Request $request, Event $event, DeleteEvent $deleteEvent): RedirectResponse
    {
        Gate::authorize('delete', $event);

        /** @var User $user */
        $user = $request->user();

        $deleteEvent->handle($user, $event);

        return redirect()
            ->route('organizer.events.index')
            ->with('status', 'Draf acara berhasil dihapus.');
    }
}
