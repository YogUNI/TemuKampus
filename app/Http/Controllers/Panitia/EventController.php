<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\Events\CreateEvent;
use App\Actions\Events\UpdateEvent;
use App\Http\Requests\Panitia\StoreEventRequest;
use App\Http\Requests\Panitia\UpdateEventRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Wizard event (F-10) — sub-step 6.2 & 6.3.
 *
 * Menyiapkan tampilan wizard 4 langkah untuk membuat (create) dan mengubah (edit)
 * event. Memproses penyimpanan draf dan pembaruan via CreateEvent dan UpdateEvent.
 */
class EventController
{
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
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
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
            'qrisUrl' => $event->payment_qris_path ? Storage::disk('public')->url($event->payment_qris_path) : null,
            'is_published' => $event->wasEverPublished(),
            'active_registrations_count' => $event->registrations()->active()->count(),
            'has_active_registrations' => $event->registrations()->active()->count() > 0,
        ];

        return view('panitia.events.edit', [
            'event' => $event,
            'organization' => $organization,
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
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

        return redirect()
            ->route('organizer.events.edit', $event)
            ->with('status', 'Draf acara berhasil diperbarui.');
    }
}
