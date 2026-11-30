<?php

use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Pengajuan menjadi penyelenggara acara (F-07) dari aplikasi.
 *
 * Memakai FormRequest + action + policy yang sama dengan website, jadi syarat
 * pengajuan (satu pengajuan aktif, organisasi harus aktif, alasan minimal)
 * harus identik.
 */
beforeEach(function () {
    $this->user = User::factory()->umb()->create(['email_verified_at' => now()]);
    Faculty::factory()->create();
});

it('menampilkan status pengajuan dan pilihan yang tersedia', function () {
    Organization::factory()->create(['name' => 'BEM FASILKOM']);

    Sanctum::actingAs($this->user);

    $response = $this->getJson('/api/v1/organizer-applications');

    $response->assertOk()
        ->assertJsonPath('data.can_apply', true)
        ->assertJsonPath('data.latest_application', null);

    expect($response->json('data.organizations'))->toHaveCount(1)
        ->and($response->json('data.types'))->toHaveCount(count(OrganizationType::cases()) - 1)
        ->and($response->json('data.study_programs'))->toBeArray();
});

it('mengirim pengajuan organisasi baru', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/organizer-applications', [
        'mode' => 'new',
        'proposed_org_name' => 'UKM Fotografi UMB',
        'proposed_org_type' => OrganizationType::Ukm->value,
        'reason' => 'Ingin menyelenggarakan pelatihan fotografi untuk mahasiswa UMB.',
    ])->assertCreated();

    $application = OrganizerApplication::where('user_id', $this->user->id)->first();

    expect($application)->not->toBeNull()
        ->and($application->proposed_org_name)->toBe('UKM Fotografi UMB')
        ->and($application->organization_id)->toBeNull();
});

it('menolak pengajuan kedua selama masih ada yang menunggu', function () {
    OrganizerApplication::factory()->create([
        'user_id' => $this->user->id,
        'status' => 'pending',
    ]);

    Sanctum::actingAs($this->user);

    $this->getJson('/api/v1/organizer-applications')
        ->assertOk()
        ->assertJsonPath('data.can_apply', false);

    $this->postJson('/api/v1/organizer-applications', [
        'mode' => 'new',
        'proposed_org_name' => 'UKM Kedua',
        'proposed_org_type' => OrganizationType::Ukm->value,
        'reason' => 'Mencoba mengajukan untuk kedua kalinya saat masih menunggu.',
    ])->assertForbidden();
});

it('menolak pengajuan tanpa alasan yang cukup', function () {
    Sanctum::actingAs($this->user);

    $this->postJson('/api/v1/organizer-applications', [
        'mode' => 'new',
        'proposed_org_name' => 'UKM Tanpa Alasan',
        'proposed_org_type' => OrganizationType::Ukm->value,
        'reason' => 'x',
    ])->assertStatus(422);
});

it('superadmin tidak perlu mengajukan peran penyelenggara', function () {
    Sanctum::actingAs(User::factory()->superadmin()->create());

    $this->getJson('/api/v1/organizer-applications')->assertForbidden();
});

it('menyajikan berkas kalender .ics untuk acara', function () {
    $org = Organization::factory()->create();
    $event = \App\Models\Event::factory()->published()->create([
        'organization_id' => $org->id,
        'slug' => 'acara-kalender-uji',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $response = $this->get("/api/v1/events/{$event->slug}/calendar");

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/calendar')
        ->and($response->getContent())->toContain('BEGIN:VCALENDAR');
});

it('kalender acara yang tidak ada mengembalikan 404', function () {
    $this->get('/api/v1/events/tidak-ada-sama-sekali/calendar')->assertNotFound();
});
