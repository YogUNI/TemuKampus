<?php

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Sub-step 5.1 — Form Pengajuan Penyelenggara & Tampilan Status
| Acuan: docs/01-PRD.md FR-ORG-002..005, BR-17, docs/05-FEATURE-SPECS-A.md §F-07
|--------------------------------------------------------------------------
*/

describe('Sub-step 5.1 Organizer Application Page and Status View', function () {
    beforeEach(function () {
        $this->withoutVite();
    });

    it('redirects unauthenticated guest to login when accessing application page', function () {
        $this->get('/ajukan-penyelenggara')
            ->assertRedirect('/login');
    });

    it('redirects unverified user to email verification notice', function () {
        $user = User::factory()->umb()->unverified()->create();

        $this->actingAs($user)
            ->get('/ajukan-penyelenggara')
            ->assertRedirect('/email/verify');
    });

    it('redirects superadmin to admin dashboard', function () {
        $superadmin = User::factory()->umb()->superadmin()->create();

        $this->actingAs($superadmin)
            ->get('/ajukan-penyelenggara')
            ->assertRedirect(route('admin.dashboard'));
    });

    it('renders application form for verified user without pending applications', function () {
        $user = User::factory()->umb()->create();

        $activeOrg = Organization::factory()->create([
            'name' => 'BEM Universitas Mercu Buana',
            'type' => OrganizationType::BemUniversitas,
            'status' => OrganizationStatus::Active,
        ]);

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $program = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'name' => 'Teknik Informatika',
            'code' => '415',
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertSee('Ajukan Penyelenggara Acara')
            ->assertSee('Bergabung ke Organisasi Ada')
            ->assertSee('Daftarkan Organisasi Baru')
            ->assertSee('BEM Universitas Mercu Buana')
            ->assertSee('Himpunan Mahasiswa')
            ->assertSee('Teknik Informatika')
            ->assertSee('Fakultas Ilmu Komputer')
            ->assertSee('Alasan & Peranmu di Organisasi')
            ->assertSee('Kirim Pengajuan')
            ->assertDontSee('Tipe Organisasi: Kampus'); // 'kampus' dilarang untuk diusulkan pemohon
    });

    it('does not list organizations where the user is already a member', function () {
        $user = User::factory()->umb()->create();

        $joinedOrg = Organization::factory()->create([
            'name' => 'UKM Teater Mercu',
            'status' => OrganizationStatus::Active,
        ]);

        OrganizationMember::factory()->create([
            'organization_id' => $joinedOrg->id,
            'user_id' => $user->id,
            'role' => OrganizationRole::Staff,
        ]);

        $otherOrg = Organization::factory()->create([
            'name' => 'UKM Musik Mercu',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertSee('UKM Musik Mercu')
            ->assertDontSee('UKM Teater Mercu');
    });

    it('does not list suspended organizations in the available organizations dropdown', function () {
        $user = User::factory()->umb()->create();

        Organization::factory()->suspended()->create([
            'name' => 'Organisasi Bermasalah',
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertDontSee('Organisasi Bermasalah');
    });

    it('renders pending status card and hides the form when user has a pending application (FR-ORG-003, F-07)', function () {
        $user = User::factory()->umb()->create();

        $org = Organization::factory()->create([
            'name' => 'HIMA Sistem Informasi',
            'status' => OrganizationStatus::Active,
        ]);

        $application = OrganizerApplication::factory()->create([
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'reason' => 'Saya adalah ketua divisi kepanitiaan tahun 2026.',
            'status' => ApplicationStatus::Pending,
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertSee('Menunggu Ditinjau')
            ->assertSee('Pengajuan Penyelenggara Sedang Ditinjau')
            ->assertSee('HIMA Sistem Informasi')
            ->assertSee('Saya adalah ketua divisi kepanitiaan tahun 2026.')
            ->assertSee('Pengajuan ditinjau admin TemuKampus. Biasanya membutuhkan')
            ->assertDontSee('Kirim Pengajuan'); // Form pengajuan baru disembunyikan
    });

    it('renders approved status card with button to panel when user application was approved', function () {
        $user = User::factory()->umb()->admin()->create();

        $org = Organization::factory()->create([
            'name' => 'BEM Fasilkom',
            'status' => OrganizationStatus::Active,
        ]);

        OrganizerApplication::factory()->approved()->create([
            'user_id' => $user->id,
            'organization_id' => $org->id,
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertSee('Kamu Sudah Menjadi Penyelenggara')
            ->assertSee('Buka Panel Panitia');
    });

    it('renders rejected status card with review notes and option to re-apply (FR-ORG-005, F-07)', function () {
        $user = User::factory()->umb()->create();

        $org = Organization::factory()->create([
            'name' => 'UKM Robotika',
            'status' => OrganizationStatus::Active,
        ]);

        OrganizerApplication::factory()->rejected()->withProtected([
            'review_note' => 'Lampiran SK pengurus organisasi belum valid. Harap perjelas jabatanmu.',
        ])->create([
            'user_id' => $user->id,
            'organization_id' => $org->id,
        ]);

        $response = $this->actingAs($user)->get('/ajukan-penyelenggara');

        $response->assertOk()
            ->assertSee('Pengajuan Sebelumnya Belum Dapat Disetujui')
            ->assertSee('Lampiran SK pengurus organisasi belum valid. Harap perjelas jabatanmu.')
            ->assertSee('Ajukan Lagi')
            ->assertSee('Kirim Pengajuan');
    });
});
