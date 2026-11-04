<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| FR-ORG-008: Owner mengundang / menghapus staf
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->owner = User::factory()->umb()->admin()->create();
    $this->org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $this->owner->id,
        'role' => OrganizationRole::Owner,
    ]);
});

it('owner mengundang staf lewat email terdaftar: anggota + role admin diberikan (FR-ORG-008)', function () {
    $invitee = User::factory()->umb()->create();

    $response = $this->actingAs($this->owner)
        ->post(route('organizer.organization.members.store', $this->org), [
            'email' => $invitee->email,
        ]);

    $response->assertSessionHas('status');
    expect($response->status())->toBe(302);

    $member = OrganizationMember::query()
        ->where('organization_id', $this->org->id)
        ->where('user_id', $invitee->id)
        ->first();

    expect($member)->not->toBeNull()
        ->and($member->role)->toBe(OrganizationRole::Staff)
        ->and($invitee->refresh()->role)->toBe(Role::Admin);
});

it('menolak undangan email yang tidak terdaftar, akun superadmin, akun ditangguhkan, atau anggota ganda', function () {
    foreach ([
        ['email' => 'tidak-ada@example.test'],
        ['email' => User::factory()->superadmin()->create()->email],
        ['email' => User::factory()->suspended()->create()->email],
    ] as $payload) {
        $this->actingAs($this->owner)
            ->post(route('organizer.organization.members.store', $this->org), $payload)
            ->assertSessionHasErrors('email');
    }

    // Anggota ganda
    $existingMember = OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => User::factory()->umb()->admin()->create()->id,
        'role' => OrganizationRole::Staff,
    ]);

    $this->actingAs($this->owner)
        ->post(route('organizer.organization.members.store', $this->org), [
            'email' => $existingMember->user->email,
        ])
        ->assertSessionHasErrors('email');
});

it('owner menghapus staf dan menurunkan role admin bila organisasi terakhir (BR-18)', function () {
    $staff = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $staff->id,
        'role' => OrganizationRole::Staff,
    ]);

    $this->actingAs($this->owner)
        ->delete(route('organizer.organization.members.destroy', [$this->org, $staff]))
        ->assertSessionHas('status');

    expect(OrganizationMember::where('user_id', $staff->id)->exists())->toBeFalse()
        ->and($staff->refresh()->role)->toBe(Role::User); // BR-18
});

it('tidak bisa menghapus owner lewat alur anggota', function () {
    $otherOwner = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $otherOwner->id,
        'role' => OrganizationRole::Owner,
    ]);

    $this->actingAs($this->owner)
        ->delete(route('organizer.organization.members.destroy', [$this->org, $otherOwner]))
        ->assertSessionHasErrors('member');

    expect(OrganizationMember::where('user_id', $otherOwner->id)->exists())->toBeTrue();
});

it('staf tidak dapat mengakses halaman anggota (owner saja)', function () {
    $staff = User::factory()->umb()->admin()->create();
    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $staff->id,
        'role' => OrganizationRole::Staff,
    ]);

    $this->actingAs($staff)
        ->get(route('organizer.organization.members.index', $this->org))
        ->assertForbidden();
});

it('daftar anggota tampil dengan label role dan tombol hapus untuk staf', function () {
    $staff = User::factory()->umb()->admin()->create(['name' => 'Staf Uji']);
    OrganizationMember::create([
        'organization_id' => $this->org->id,
        'user_id' => $staff->id,
        'role' => OrganizationRole::Staff,
    ]);

    $this->actingAs($this->owner)
        ->get(route('organizer.organization.members.index', $this->org))
        ->assertOk()
        ->assertSee('Staf Uji')
        ->assertSee('Owner')
        ->assertSee('Undang Staf');
});
