<?php

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\OrganizationSuspendedNotification;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->withoutVite();
});

it('denies guests, regular users, and panitia from accessing organization management', function () {
    $this->get('/admin/organisasi')->assertRedirect('/login');

    $user = User::factory()->umb()->create();
    $this->actingAs($user)->get('/admin/organisasi')->assertForbidden();

    $panitia = User::factory()->umb()->admin()->create();
    $this->actingAs($panitia)->get('/admin/organisasi')->assertForbidden();
});

it('renders organization management index with metrics and list', function () {
    $superadmin = User::factory()->superadmin()->create();

    $faculty = Faculty::factory()->create(['name' => 'Fakultas Teknik', 'code' => 'FT']);
    $prodi = StudyProgram::factory()->create(['faculty_id' => $faculty->id, 'name' => 'Teknik Elektro', 'code' => '411']);

    $orgActive = Organization::factory()->create([
        'name' => 'HIMA Teknik Elektro',
        'slug' => 'hima-te',
        'type' => OrganizationType::Hima,
        'faculty_id' => $faculty->id,
        'study_program_id' => $prodi->id,
        'status' => OrganizationStatus::Active,
    ]);

    $orgSuspended = Organization::factory()->suspended()->create([
        'name' => 'UKM Nonaktif Bermasalah',
        'slug' => 'ukm-nonaktif',
        'type' => OrganizationType::Ukm,
    ]);

    $response = $this->actingAs($superadmin)->get('/admin/organisasi');

    $response->assertOk()
        ->assertSee('Manajemen Organisasi')
        ->assertSee('Total Organisasi')
        ->assertSee('Organisasi Aktif')
        ->assertSee('Ditangguhkan')
        ->assertSee('HIMA Teknik Elektro')
        ->assertSee('/o/hima-te')
        ->assertSee('UKM Nonaktif Bermasalah')
        ->assertSee('/o/ukm-nonaktif');
});

it('filters organizations by search, type, and status', function () {
    $superadmin = User::factory()->superadmin()->create();

    $orgA = Organization::factory()->create([
        'name' => 'BEM Fasilkom UMB',
        'slug' => 'bem-fasilkom',
        'type' => OrganizationType::BemFakultas,
        'status' => OrganizationStatus::Active,
    ]);

    $orgB = Organization::factory()->create([
        'name' => 'UKM Paduan Suara',
        'slug' => 'ukm-padus',
        'type' => OrganizationType::Ukm,
        'status' => OrganizationStatus::Active,
    ]);

    $orgC = Organization::factory()->suspended()->create([
        'name' => 'HIMA Sistem Informasi',
        'slug' => 'hima-si',
        'type' => OrganizationType::Hima,
    ]);

    // Test search by name/slug
    $this->actingAs($superadmin)
        ->get('/admin/organisasi?q=Paduan')
        ->assertOk()
        ->assertSee('UKM Paduan Suara')
        ->assertDontSee('BEM Fasilkom UMB');

    // Test filter by type
    $this->actingAs($superadmin)
        ->get('/admin/organisasi?type=ukm')
        ->assertOk()
        ->assertSee('UKM Paduan Suara')
        ->assertDontSee('BEM Fasilkom UMB')
        ->assertDontSee('HIMA Sistem Informasi');

    // Test filter by status: suspended
    $this->actingAs($superadmin)
        ->get('/admin/organisasi?status=suspended')
        ->assertOk()
        ->assertSee('HIMA Sistem Informasi')
        ->assertDontSee('BEM Fasilkom UMB')
        ->assertDontSee('UKM Paduan Suara');
});

it('allows superadmin to suspend an organization, logging and notifying owners', function () {
    Notification::fake();

    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create([
        'name' => 'UKM Robotika',
        'slug' => 'ukm-robotika',
        'status' => OrganizationStatus::Active,
    ]);

    $owner = User::factory()->umb()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $owner->id,
    ]);

    $reason = 'Pelanggaran tata tertib penggunaan laboratorium kampus berulang kali.';

    $response = $this->actingAs($superadmin)->post("/admin/organisasi/{$org->id}/suspend", [
        'reason' => $reason,
    ]);

    $response->assertRedirect('/admin/organisasi');
    $response->assertSessionHas('status', "Organisasi {$org->name} berhasil ditangguhkan.");

    $org->refresh();
    expect($org->status)->toBe(OrganizationStatus::Suspended);

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'organization.suspend')
        ->where('target_id', $org->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->reason)->toBe($reason);
    expect($log->meta['organization_name'])->toBe('UKM Robotika');

    // Verify notification sent to owner
    Notification::assertSentTo($owner, OrganizationSuspendedNotification::class, function ($n) use ($org, $reason) {
        return $n->organization->id === $org->id && $n->reason === $reason;
    });

    // Public effect: /o/{slug} returns 404
    $this->get("/o/{$org->slug}")->assertNotFound();
});

it('validates suspension reason for organization', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create();

    // Required
    $this->actingAs($superadmin)
        ->post("/admin/organisasi/{$org->id}/suspend", ['reason' => ''])
        ->assertSessionHasErrors('reason');

    // Min 10
    $this->actingAs($superadmin)
        ->post("/admin/organisasi/{$org->id}/suspend", ['reason' => 'Pendek'])
        ->assertSessionHasErrors('reason');

    // Max 500
    $this->actingAs($superadmin)
        ->post("/admin/organisasi/{$org->id}/suspend", ['reason' => str_repeat('z', 501)])
        ->assertSessionHasErrors('reason');
});

it('forbids suspending an already suspended organization', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->suspended()->create();

    $this->actingAs($superadmin)
        ->post("/admin/organisasi/{$org->id}/suspend", [
            'reason' => 'Mencoba menangguhkan organisasi yang sudah suspended.',
        ])
        ->assertForbidden();
});

it('allows superadmin to unsuspend an organization and logs action', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->suspended()->create([
        'name' => 'BEM Fasilkom Pemulihan',
        'slug' => 'bem-fasilkom-pulih',
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/organisasi/{$org->id}/aktifkan");

    $response->assertRedirect('/admin/organisasi');
    $response->assertSessionHas('status', "Organisasi {$org->name} berhasil diaktifkan kembali.");

    $org->refresh();
    expect($org->status)->toBe(OrganizationStatus::Active);

    // Verify ModerationLog
    $log = ModerationLog::query()
        ->where('action', 'organization.unsuspend')
        ->where('target_id', $org->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->actor_id)->toBe($superadmin->id);
    expect($log->meta['organization_name'])->toBe('BEM Fasilkom Pemulihan');

    // Public effect: /o/{slug} returns 200 OK
    $this->get("/o/{$org->slug}")->assertOk();
});

it('forbids unsuspending an organization that is already active', function () {
    $superadmin = User::factory()->superadmin()->create();
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    $this->actingAs($superadmin)
        ->post("/admin/organisasi/{$org->id}/aktifkan")
        ->assertForbidden();
});
