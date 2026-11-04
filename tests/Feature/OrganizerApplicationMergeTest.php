<?php

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| FR-ORG-002: Menyetujui pengajuan bisa digabung ke organisasi yang sudah ada
|--------------------------------------------------------------------------
*/

it('merge: application with organization_id joins the existing active organization as staff', function () {
    $superadmin = User::factory()->superadmin()->create();
    $existing = Organization::factory()->create([
        'name' => 'BEM Fasilkom UMB',
        'status' => OrganizationStatus::Active,
    ]);
    $applicant = User::factory()->umb()->create();
    $application = OrganizerApplication::factory()->create([
        'user_id' => $applicant->id,
        'status' => ApplicationStatus::Pending,
        'organization_id' => null,
        'proposed_org_name' => 'BEM Fasilkom',
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui", [
        'organization_id' => $existing->id,
    ]);

    $response->assertSessionHas('status', 'Disetujui.');

    $application->refresh();
    expect($application->organization_id)->toBe($existing->id)
        ->and($application->status)->toBe(ApplicationStatus::Approved)
        ->and(OrganizationMember::query()
            ->where('organization_id', $existing->id)
            ->where('user_id', $applicant->id)
            ->value('role'))->toBe(OrganizationRole::Staff)
        ->and($applicant->refresh()->role)->toBe(Role::Admin);

    // Tidak boleh ada organisasi baru dengan nama yang diusulkan
    expect(Organization::query()->where('name', 'BEM Fasilkom')->exists())->toBeFalse();
});

it('merge: menolak organisasi tujuan yang sedang ditangguhkan', function () {
    $superadmin = User::factory()->superadmin()->create();
    $suspended = Organization::factory()->suspended()->create();
    $applicant = User::factory()->umb()->create();
    $application = OrganizerApplication::factory()->create([
        'user_id' => $applicant->id,
        'status' => ApplicationStatus::Pending,
        'organization_id' => null,
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui", [
        'organization_id' => $suspended->id,
    ]);

    $response->assertSessionHasErrors('organization_id');
    expect($application->refresh()->status)->toBe(ApplicationStatus::Pending);
});

it('merge: mengganti organisasi tujuan yang sudah terarah memicu error', function () {
    $superadmin = User::factory()->superadmin()->create();
    $orgA = Organization::factory()->create(['status' => OrganizationStatus::Active]);
    $orgB = Organization::factory()->create(['status' => OrganizationStatus::Active]);
    $applicant = User::factory()->umb()->create();
    $application = OrganizerApplication::factory()->create([
        'user_id' => $applicant->id,
        'status' => ApplicationStatus::Pending,
        'organization_id' => $orgA->id,
    ]);

    $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui", [
        'organization_id' => $orgB->id,
    ]);

    $response->assertSessionHasErrors('organization_id');
});
