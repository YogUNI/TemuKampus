<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;

describe('Sub-step 5.5 Org Switcher untuk Admin Multi-Organisasi (FR-ORG-009, F-09, Arch §10.4)', function () {

    it('shows static organization badge when user belongs to only 1 organization', function () {
        $org = Organization::factory()->create([
            'name' => 'BEM FASILKOM',
            'status' => OrganizationStatus::Active,
        ]);

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        $response = $this->actingAs($admin)->get("/panitia/organisasi/{$org->id}/ubah");

        $response->assertOk()
            ->assertSee('BEM FASILKOM')
            ->assertDontSee('name="organization_id"', false);
    });

    it('renders org switcher select with roles when user belongs to multiple organizations', function () {
        $orgA = Organization::factory()->create([
            'name' => 'UKM Musik',
            'status' => OrganizationStatus::Active,
        ]);

        $orgB = Organization::factory()->create([
            'name' => 'UKM Debat',
            'status' => OrganizationStatus::Active,
        ]);

        $multiAdmin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $multiAdmin->id,
            'role' => OrganizationRole::Owner,
        ]);
        OrganizationMember::create([
            'organization_id' => $orgB->id,
            'user_id' => $multiAdmin->id,
            'role' => OrganizationRole::Staff,
        ]);

        $response = $this->actingAs($multiAdmin)->get("/panitia/organisasi/{$orgA->id}/ubah");

        $response->assertOk()
            ->assertSee('name="organization_id"', false)
            ->assertSee('UKM Musik (Owner)')
            ->assertSee('UKM Debat (Staff)');
    });

    it('allows multi-org admin to switch active organization via POST /panitia/organisasi-aktif', function () {
        $orgA = Organization::factory()->create([
            'name' => 'UKM Musik',
            'status' => OrganizationStatus::Active,
        ]);

        $orgB = Organization::factory()->create([
            'name' => 'UKM Debat',
            'status' => OrganizationStatus::Active,
        ]);

        $multiAdmin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $multiAdmin->id,
            'role' => OrganizationRole::Owner,
        ]);
        OrganizationMember::create([
            'organization_id' => $orgB->id,
            'user_id' => $multiAdmin->id,
            'role' => OrganizationRole::Staff,
        ]);

        $response = $this->actingAs($multiAdmin)
            ->from("/panitia/organisasi/{$orgA->id}/ubah")
            ->post('/panitia/organisasi-aktif', [
                'organization_id' => $orgB->id,
            ]);

        $response->assertRedirect("/panitia/organisasi/{$orgA->id}/ubah")
            ->assertSessionHas('status', 'Organisasi aktif berhasil diubah ke UKM Debat.')
            ->assertSessionHas('active_organization_id', $orgB->id);

        expect($multiAdmin->fresh()->activeOrganization()?->id)->toBe($orgB->id);
    });

    it('forbids switching to an organization where user is not a member (IDOR guard, 403)', function () {
        $orgA = Organization::factory()->create(['name' => 'Organisasi Saya']);
        $foreignOrg = Organization::factory()->create(['name' => 'Organisasi Orang Lain']);

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        $response = $this->actingAs($admin)->post('/panitia/organisasi-aktif', [
            'organization_id' => $foreignOrg->id,
        ]);

        $response->assertForbidden();

        expect(session('active_organization_id'))->not->toBe($foreignOrg->id);
    });

    it('forbids switching to a suspended organization even if user is a member (403)', function () {
        $orgA = Organization::factory()->create();
        $orgSuspended = Organization::factory()->suspended()->create();

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);
        OrganizationMember::create([
            'organization_id' => $orgSuspended->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        $response = $this->actingAs($admin)->post('/panitia/organisasi-aktif', [
            'organization_id' => $orgSuspended->id,
        ]);

        $response->assertForbidden();
    });

    it('rejects tampered session and falls back to users first legitimate active organization', function () {
        $myOrg = Organization::factory()->create(['name' => 'Organisasi Sah']);
        $foreignOrg = Organization::factory()->create(['name' => 'Organisasi Terlarang']);

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $myOrg->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        // Simulasikan session dimanipulasi dengan ID organisasi asing
        session(['active_organization_id' => $foreignOrg->id]);

        $resolvedOrg = $admin->activeOrganization();

        // Server wajib memvalidasi dan mengabaikan session palsu
        expect($resolvedOrg?->id)->toBe($myOrg->id)
            ->and(session('active_organization_id'))->toBe($myOrg->id);
    });

    it('falls back to legitimate organization if active organization becomes suspended', function () {
        $orgA = Organization::factory()->create(['name' => 'Organisasi A']);
        $orgB = Organization::factory()->create(['name' => 'Organisasi B']);

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);
        OrganizationMember::create([
            'organization_id' => $orgB->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Staff,
        ]);

        // Set active org ke Org B
        session(['active_organization_id' => $orgB->id]);

        // Org B ditangguhkan
        $orgB->forceFill(['status' => OrganizationStatus::Suspended])->save();

        $resolved = $admin->activeOrganization();

        // Sesi di-reset ke Org A (satu-satunya yang aktif)
        expect($resolved?->id)->toBe($orgA->id)
            ->and(session('active_organization_id'))->toBe($orgA->id);
    });

    it('uses active organization on panitia event creation page', function () {
        $orgA = Organization::factory()->create(['name' => 'HIMA TI']);
        $orgB = Organization::factory()->create(['name' => 'UKM Robotika']);

        $admin = User::factory()->umb()->admin()->create();
        OrganizationMember::create([
            'organization_id' => $orgA->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);
        OrganizationMember::create([
            'organization_id' => $orgB->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        // Aktifkan Org B
        $this->actingAs($admin)
            ->withSession(['active_organization_id' => $orgB->id])
            ->get('/panitia/acara/buat')
            ->assertOk()
            ->assertSee('UKM Robotika');
    });

    it('validates organization_id is required and exists in database', function () {
        $admin = User::factory()->umb()->admin()->create();

        $this->actingAs($admin)
            ->post('/panitia/organisasi-aktif', [])
            ->assertSessionHasErrors(['organization_id']);

        $this->actingAs($admin)
            ->post('/panitia/organisasi-aktif', ['organization_id' => 999999])
            ->assertSessionHasErrors(['organization_id']);
    });

});
