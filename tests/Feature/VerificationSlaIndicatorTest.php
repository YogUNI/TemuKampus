<?php

use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| SLA 1×24 jam di antrean verifikasi (F-26) — indikator umur & overdue
|--------------------------------------------------------------------------
*/

it('antrean verifikasi menampilkan waktu tunggu dan penanda melewati 24 jam', function () {
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Owner,
    ]);

    $event = Event::factory()->published()->create(['organization_id' => $org->id]);
    $participant = User::factory()->umb()->create();

    $fresh = Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $participant->id,
        'status' => RegistrationStatus::PendingVerification,
    ]);

    Registration::query()->where('id', $fresh->id)->update([
        'created_at' => now()->subHours(25),
    ]);

    $this->actingAs($panitia)
        ->get(route('organizer.verification.index', $event))
        ->assertOk()
        ->assertSee('Menunggu sejak', false)
        ->assertSee('> 24 jam', false)
        ->assertSee('melewati 24 jam');
});

it('antrean tanpa item melewati SLA tidak menampilkan penanda overdue', function () {
    $org = Organization::factory()->create();
    $panitia = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $org->id,
        'user_id' => $panitia->id,
        'role' => OrganizationRole::Owner,
    ]);

    $event = Event::factory()->published()->create(['organization_id' => $org->id]);
    $participant = User::factory()->umb()->create();

    Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $participant->id,
        'status' => RegistrationStatus::PendingVerification,
    ]);

    $this->actingAs($panitia)
        ->get(route('organizer.verification.index', $event))
        ->assertOk()
        ->assertDontSee('melewati 24 jam');
});
