<?php

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\User;
use App\Notifications\OrganizerApplicationApprovedNotification;
use App\Notifications\OrganizerApplicationRejectedNotification;
use Illuminate\Support\Facades\Notification;

describe('Sub-step 5.3 Review Organizer Application (FR-ORG-004, F-08, BR-17, Arch §7.6)', function () {

    it('denies guests, regular users, and non-superadmin panitia from accessing admin review page', function () {
        $guestRes = $this->get('/admin/pengajuan');
        $guestRes->assertRedirect('/login');

        $user = User::factory()->umb()->create();
        $userRes = $this->actingAs($user)->get('/admin/pengajuan');
        $userRes->assertForbidden();

        $admin = User::factory()->umb()->admin()->create();
        $adminRes = $this->actingAs($admin)->get('/admin/pengajuan');
        $adminRes->assertForbidden();
    });

    it('renders admin applications index with pending, approved, and rejected tabs', function () {
        $superadmin = User::factory()->superadmin()->create();

        // 2 pending
        OrganizerApplication::factory()->count(2)->create([
            'status' => ApplicationStatus::Pending,
        ]);

        // 1 approved
        OrganizerApplication::factory()->approved()->create();

        // 1 rejected
        OrganizerApplication::factory()->rejected()->create();

        $response = $this->actingAs($superadmin)->get('/admin/pengajuan');

        $response->assertOk()
            ->assertSee('Pengajuan Penyelenggara')
            ->assertSee('Menunggu')
            ->assertSee('Disetujui')
            ->assertSee('Ditolak')
            ->assertSee('Tinjau');
    });

    it('renders detail view of an organizer application with applicant and organization info', function () {
        $superadmin = User::factory()->superadmin()->create();

        $applicant = User::factory()->umb()->create([
            'name' => 'Kurniawan Prasetyo',
            'email' => 'kurniawan@example.com',
            'phone' => '081299887766',
        ]);

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'proposed_org_name' => 'UKM Robotika Mercu',
            'proposed_org_type' => OrganizationType::Ukm,
            'reason' => 'Saya adalah ketua inisiator komunitas robotika mahasiswa tingkat kampus.',
            'status' => ApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($superadmin)->get("/admin/pengajuan/{$application->id}");

        $response->assertOk()
            ->assertSee('Kurniawan Prasetyo')
            ->assertSee('kurniawan@example.com')
            ->assertSee('081299887766')
            ->assertSee('UKM Robotika Mercu')
            ->assertSee('Saya adalah ketua inisiator komunitas robotika mahasiswa tingkat kampus.')
            ->assertSee('Setujui Pengajuan')
            ->assertSee('Tolak Pengajuan');
    });

    it('approves application for existing organization and assigns staff role (BR-17, F-08)', function () {
        Notification::fake();

        $superadmin = User::factory()->superadmin()->create(['name' => 'Super Admin']);
        $applicant = User::factory()->umb()->create(['role' => Role::User]);

        $org = Organization::factory()->create([
            'name' => 'BEM Fasilkom',
            'status' => OrganizationStatus::Active,
        ]);

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'organization_id' => $org->id,
            'status' => ApplicationStatus::Pending,
            'reason' => 'Pengajuan menjadi staf kepanitiaan di BEM Fasilkom.',
        ]);

        $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui");

        $response->assertRedirect(route('admin.applications.index'))
            ->assertSessionHas('status', 'Disetujui.');

        // Status pengajuan berubah menjadi approved
        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::Approved)
            ->and($application->reviewed_by)->toBe($superadmin->id)
            ->and($application->reviewed_at)->not->toBeNull();

        // Role user berubah menjadi admin (panitia)
        $applicant->refresh();
        expect($applicant->role)->toBe(Role::Admin);

        // Anggota ditambahkan ke organization_members sebagai staff
        $membership = OrganizationMember::query()
            ->where('organization_id', $org->id)
            ->where('user_id', $applicant->id)
            ->first();

        expect($membership)->not->toBeNull()
            ->and($membership->role)->toBe(OrganizationRole::Staff);

        // Moderation log dicatat
        $this->assertDatabaseHas('moderation_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'application.approve',
            'target_type' => 'organizer_application',
            'target_id' => $application->id,
        ]);

        // Email M10 dikirimkan ke pemohon
        Notification::assertSentTo($applicant, OrganizerApplicationApprovedNotification::class);
    });

    it('approves application for new organization, creates organization with unique slug, and assigns owner role (BR-17, F-08)', function () {
        Notification::fake();

        $superadmin = User::factory()->superadmin()->create();
        $applicant = User::factory()->umb()->create(['role' => Role::User]);

        $faculty = Faculty::factory()->create();

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'organization_id' => null,
            'proposed_org_name' => 'UKM Tari Tradisional Mercu',
            'proposed_org_type' => OrganizationType::Ukm,
            'status' => ApplicationStatus::Pending,
            'reason' => 'Mewadahi mahasiswa pelestari kesenian tari tradisional nusantara.',
        ]);

        $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui", [
            'name' => 'UKM Tari Tradisional UMB',
            'type' => OrganizationType::Ukm->value,
            'faculty_id' => $faculty->id,
        ]);

        $response->assertRedirect(route('admin.applications.index'));

        // Organisasi baru terbuat
        $newOrg = Organization::query()->where('name', 'UKM Tari Tradisional UMB')->first();
        expect($newOrg)->not->toBeNull()
            ->and($newOrg->slug)->toBe('ukm-tari-tradisional-umb')
            ->and($newOrg->type)->toBe(OrganizationType::Ukm)
            ->and($newOrg->status)->toBe(OrganizationStatus::Active);

        // Application terhubung ke organisasi baru
        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::Approved)
            ->and($application->organization_id)->toBe($newOrg->id);

        // Pemohon menjadi owner
        $membership = OrganizationMember::query()
            ->where('organization_id', $newOrg->id)
            ->where('user_id', $applicant->id)
            ->first();

        expect($membership)->not->toBeNull()
            ->and($membership->role)->toBe(OrganizationRole::Owner);

        // Role pemohon menjadi admin
        $applicant->refresh();
        expect($applicant->role)->toBe(Role::Admin);

        // Email M10 terkirim
        Notification::assertSentTo($applicant, OrganizerApplicationApprovedNotification::class);
    });

    it('generates unique numeric suffix slug if organization slug collides (F-08)', function () {
        Organization::factory()->create(['name' => 'UKM Teater', 'slug' => 'ukm-teater']);

        $slug2 = Organization::generateUniqueSlug('UKM Teater');
        expect($slug2)->toBe('ukm-teater-2');

        Organization::factory()->create(['name' => 'UKM Teater 2', 'slug' => 'ukm-teater-2']);

        $slug3 = Organization::generateUniqueSlug('UKM Teater');
        expect($slug3)->toBe('ukm-teater-3');
    });

    it('does not downgrade role if the applicant is already a superadmin', function () {
        $superadmin = User::factory()->superadmin()->create();
        $applicantSuperadmin = User::factory()->superadmin()->create();

        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicantSuperadmin->id,
            'organization_id' => $org->id,
            'status' => ApplicationStatus::Pending,
        ]);

        $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui");

        $applicantSuperadmin->refresh();
        expect($applicantSuperadmin->role)->toBe(Role::Superadmin);
    });

    it('rejects organizer application with required review note and sends M11 email (F-08, BR-17)', function () {
        Notification::fake();

        $superadmin = User::factory()->superadmin()->create();
        $applicant = User::factory()->umb()->create(['role' => Role::User]);

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'proposed_org_name' => 'Organisasi Tak Jelas',
            'proposed_org_type' => OrganizationType::Lainnya,
            'status' => ApplicationStatus::Pending,
            'reason' => 'Hanya ingin mencoba membuat event.',
        ]);

        $response = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/tolak", [
            'review_note' => 'Data organisasi belum jelas. Harap lengkapi struktur kepengurusan dan kontak resmi.',
        ]);

        $response->assertRedirect(route('admin.applications.index'))
            ->assertSessionHas('status', 'Ditolak.');

        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::Rejected)
            ->and($application->reviewed_by)->toBe($superadmin->id)
            ->and($application->review_note)->toBe('Data organisasi belum jelas. Harap lengkapi struktur kepengurusan dan kontak resmi.');

        // Role tidak berubah
        $applicant->refresh();
        expect($applicant->role)->toBe(Role::User);

        // Tidak ada membership baru
        expect(OrganizationMember::query()->where('user_id', $applicant->id)->count())->toBe(0);

        // Moderation log dicatat
        $this->assertDatabaseHas('moderation_logs', [
            'actor_id' => $superadmin->id,
            'action' => 'application.reject',
            'target_type' => 'organizer_application',
            'target_id' => $application->id,
            'reason' => 'Data organisasi belum jelas. Harap lengkapi struktur kepengurusan dan kontak resmi.',
        ]);

        // Email M11 dikirim
        Notification::assertSentTo($applicant, OrganizerApplicationRejectedNotification::class);
    });

    it('validates review note is required and between 10 and 500 characters', function () {
        $superadmin = User::factory()->superadmin()->create();

        $application = OrganizerApplication::factory()->create([
            'status' => ApplicationStatus::Pending,
        ]);

        // Terlalu pendek
        $resShort = $this->actingAs($superadmin)
            ->from("/admin/pengajuan/{$application->id}")
            ->post("/admin/pengajuan/{$application->id}/tolak", [
                'review_note' => 'Pendek',
            ]);
        $resShort->assertSessionHasErrors('review_note');

        // Kosong
        $resEmpty = $this->actingAs($superadmin)
            ->from("/admin/pengajuan/{$application->id}")
            ->post("/admin/pengajuan/{$application->id}/tolak", [
                'review_note' => '',
            ]);
        $resEmpty->assertSessionHasErrors('review_note');
    });

    it('enforces idempotency and prevents double-review on already processed application (F-08)', function () {
        $superadmin = User::factory()->superadmin()->create(['name' => 'Budi Santoso']);

        $application = OrganizerApplication::factory()->approved()->create();

        // Coba setujui kembali aplikasi yang sudah approved
        $response = $this->actingAs($superadmin)
            ->from("/admin/pengajuan/{$application->id}")
            ->post("/admin/pengajuan/{$application->id}/setujui");

        $response->assertRedirect("/admin/pengajuan/{$application->id}")
            ->assertSessionHasErrors('application');
    });

    it('prevents approval when a new organization with the same name was created in the meantime (F-08)', function () {
        $superadmin = User::factory()->superadmin()->create();
        $applicant = User::factory()->umb()->create();

        $application = OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'proposed_org_name' => 'HIMA Manajemen',
            'status' => ApplicationStatus::Pending,
        ]);

        // Organisasi dengan nama sama dibuat sebelum approval dieksekusi
        Organization::factory()->create(['name' => 'hima manajemen']);

        $response = $this->actingAs($superadmin)
            ->from("/admin/pengajuan/{$application->id}")
            ->post("/admin/pengajuan/{$application->id}/setujui", [
                'name' => 'HIMA Manajemen',
            ]);

        $response->assertSessionHasErrors('name');
    });
});
