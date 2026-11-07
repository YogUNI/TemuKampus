<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventStatus;
use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Smoke test rute panel: setiap halaman panitia & superadmin harus 200.
| Tujuan: mendeteksi tautan mati (404/500) akibat route/aksi yang tidak ada.
|--------------------------------------------------------------------------
*/

function smokePanitia(): array
{
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Owner,
    ]);

    $event = Event::factory()->published()->create(['organization_id' => $org->id]);
    $peserta = User::factory()->umb()->create();
    Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $peserta->id,
        'status' => RegistrationStatus::PendingVerification,
    ]);

    return [$panitia, $org, $event];
}

it('semua halaman panel panitia merespons 200 (tidak ada route mati)', function () {
    [$panitia, $org, $event] = smokePanitia();

    $paths = [
        route('organizer.dashboard'),
        route('organizer.events.index'),
        route('panitia.events.create'),
        route('organizer.events.edit', $event),
        route('organizer.events.preview', $event),
        route('organizer.registrations.index', $event),
        route('organizer.registrations.csv', $event),
        route('organizer.registrations.sheet', $event),
        route('organizer.verification.index', $event),
        route('organizer.registrations.checkin-list', $event),
        route('organizer.organization.edit', $org),
        route('organizer.organization.members.index', $org),
    ];

    foreach ($paths as $path) {
        $this->actingAs($panitia)->get($path)->assertOk();
    }
});

it('semua halaman panel superadmin merespons 200 (tidak ada route mati)', function () {
    $superadmin = User::factory()->superadmin()->create();
    $applicant = User::factory()->umb()->create();
    $application = OrganizerApplication::factory()->create([
        'user_id' => $applicant->id,
        'status' => ApplicationStatus::Pending,
        'organization_id' => null,
    ]);
    $event = Event::factory()->create(['status' => EventStatus::Published]);
    $user = User::factory()->umb()->create();

    $paths = [
        route('admin.dashboard'),
        route('admin.applications.index'),
        route('admin.applications.show', $application),
        route('admin.events.index'),
        route('admin.users.index'),
        route('admin.organizations.index'),
        route('admin.master.faculties.index'),
        route('admin.master.study-programs.index'),
        route('admin.master.categories.index'),
        route('admin.logs.index'),
        route('admin.logs.export'),
        route('admin.users.index', ['q' => 'a', 'role' => 'admin', 'status' => 'active']),
    ];

    foreach ($paths as $path) {
        $this->actingAs($superadmin)->get($path)->assertOk();
    }

    // Halaman detail pengguna yang dipakai aksi suspend/koreksi/anonimkan.
    $this->actingAs($superadmin)
        ->get(route('admin.users.index', ['q' => $user->email]))
        ->assertOk()
        ->assertSee($user->email);
});
