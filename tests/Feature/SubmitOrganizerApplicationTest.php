<?php

use App\Actions\Organizer\SubmitOrganizerApplication;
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
use Illuminate\Validation\ValidationException;

describe('Sub-step 5.2 Submit Organizer Application (BR-17, FR-ORG-002..005, F-07)', function () {

    it('redirects unauthenticated guest to login', function () {
        $response = $this->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => 1,
            'reason' => 'Saya ingin mendaftar sebagai pengurus kepanitiaan.',
        ]);

        $response->assertRedirect('/login');
    });

    it('redirects unverified user to verification notice', function () {
        $user = User::factory()->unverified()->create();

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => 1,
            'reason' => 'Saya ingin mendaftar sebagai pengurus kepanitiaan.',
        ]);

        $response->assertRedirect(route('verification.notice'));
    });

    it('denies suspended user with redirect or forbidden', function () {
        $user = User::factory()->suspended()->create();

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => 1,
            'reason' => 'Saya ingin mendaftar sebagai pengurus kepanitiaan.',
        ]);

        $response->assertRedirect(route('login'));
    });

    it('denies superadmin from submitting organizer application with 403', function () {
        $superadmin = User::factory()->superadmin()->create();

        $org = Organization::factory()->create([
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->actingAs($superadmin)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org->id,
            'reason' => 'Superadmin tidak boleh mengajukan peran penyelenggara.',
        ]);

        $response->assertForbidden();
    });

    it('allows verified student to submit application for an existing active organization', function () {
        $user = User::factory()->umb()->create();

        $org = Organization::factory()->create([
            'name' => 'UKM Sepakbola Mercu',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org->id,
            'reason' => 'Saya adalah pengurus divisi perlengkapan UKM Sepakbola Mercu 2026.',
        ]);

        $response->assertRedirect(route('applications.create'))
            ->assertSessionHas('status', 'Pengajuanmu terkirim. Kami kabari lewat email.');

        $this->assertDatabaseHas('organizer_applications', [
            'user_id' => $user->id,
            'organization_id' => $org->id,
            'proposed_org_name' => null,
            'proposed_org_type' => null,
            'status' => ApplicationStatus::Pending->value,
            'reason' => 'Saya adalah pengurus divisi perlengkapan UKM Sepakbola Mercu 2026.',
        ]);
    });

    it('allows verified user to submit application proposing a new organization', function () {
        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Komunitas AI Mercu',
            'proposed_org_type' => OrganizationType::Ukm->value,
            'reason' => 'Komunitas mahasiswa yang fokus pada riset dan pemanfaatan kecerdasan buatan.',
        ]);

        $response->assertRedirect(route('applications.create'))
            ->assertSessionHas('status', 'Pengajuanmu terkirim. Kami kabari lewat email.');

        $this->assertDatabaseHas('organizer_applications', [
            'user_id' => $user->id,
            'organization_id' => null,
            'proposed_org_name' => 'Komunitas AI Mercu',
            'proposed_org_type' => OrganizationType::Ukm->value,
            'status' => ApplicationStatus::Pending->value,
        ]);
    });

    it('attaches faculty information to reason when proposing BEM Fakultas', function () {
        $user = User::factory()->umb()->create();
        $faculty = Faculty::factory()->create(['name' => 'Ilmu Komputer']);

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'BEM Fasilkom UMB',
            'proposed_org_type' => OrganizationType::BemFakultas->value,
            'faculty_id' => $faculty->id,
            'reason' => 'Kepengurusan BEM Fakultas Ilmu Komputer periode 2026/2027.',
        ]);

        $response->assertRedirect(route('applications.create'));

        $application = OrganizerApplication::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        expect($application->reason)->toContain('Naungan: Fakultas Ilmu Komputer');
    });

    it('attaches study program information to reason when proposing HIMA', function () {
        $user = User::factory()->umb()->create();
        $studyProgram = StudyProgram::factory()->create(['name' => 'Teknik Informatika']);

        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'HIMA Informatika Mercu',
            'proposed_org_type' => OrganizationType::Hima->value,
            'study_program_id' => $studyProgram->id,
            'reason' => 'Kepengurusan Himpunan Mahasiswa Teknik Informatika tahun 2026.',
        ]);

        $response->assertRedirect(route('applications.create'));

        $application = OrganizerApplication::query()
            ->where('user_id', $user->id)
            ->firstOrFail();

        expect($application->reason)->toContain('Naungan: Program Studi Teknik Informatika');
    });

    it('rejects proposed organization name that collides case-insensitively with existing organization (F-07)', function () {
        $user = User::factory()->umb()->create();

        Organization::factory()->create([
            'name' => 'HIMA Sistem Informasi',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->actingAs($user)->from('/ajukan-penyelenggara')->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'hima sistem informasi',
            'proposed_org_type' => OrganizationType::Hima->value,
            'reason' => 'Mencoba mendaftarkan nama yang sudah ada.',
        ]);

        $response->assertSessionHasErrors([
            'proposed_org_name' => 'Organisasi ini sudah terdaftar. Pilih dari daftar.',
        ]);
    });

    it('rejects proposed organization with type kampus (Superadmin only, F-07)', function () {
        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)->from('/ajukan-penyelenggara')->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Biro Kemahasiswaan UMB',
            'proposed_org_type' => OrganizationType::Kampus->value,
            'reason' => 'Pengajuan organisasi internal universitas.',
        ]);

        $response->assertSessionHasErrors([
            'proposed_org_type' => 'Tipe organisasi Kampus hanya dapat dibuat oleh Superadmin.',
        ]);
    });

    it('rejects applying to an organization where user is already a member', function () {
        $user = User::factory()->umb()->create();

        $org = Organization::factory()->create([
            'name' => 'UKM Teater Mercu',
            'status' => OrganizationStatus::Active,
        ]);

        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => OrganizationRole::Staff,
        ]);

        $response = $this->actingAs($user)->from('/ajukan-penyelenggara')->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org->id,
            'reason' => 'Mendaftar ulang ke organisasi yang sudah saya ikuti.',
        ]);

        $response->assertSessionHasErrors([
            'organization_id' => 'Kamu sudah menjadi anggota di organisasi ini.',
        ]);
    });

    it('allows an existing admin to apply for a second organization (F-07)', function () {
        $admin = User::factory()->umb()->admin()->create();

        $org1 = Organization::factory()->create(['name' => 'UKM Musik Mercu']);
        OrganizationMember::create([
            'organization_id' => $org1->id,
            'user_id' => $admin->id,
            'role' => OrganizationRole::Owner,
        ]);

        $org2 = Organization::factory()->create([
            'name' => 'UKM Fotografi Mercu',
            'status' => OrganizationStatus::Active,
        ]);

        $response = $this->actingAs($admin)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org2->id,
            'reason' => 'Saya juga menjabat sebagai ketua divisi media di UKM Fotografi.',
        ]);

        $response->assertRedirect(route('applications.create'))
            ->assertSessionHas('status', 'Pengajuanmu terkirim. Kami kabari lewat email.');

        $this->assertDatabaseHas('organizer_applications', [
            'user_id' => $admin->id,
            'organization_id' => $org2->id,
            'status' => ApplicationStatus::Pending->value,
        ]);
    });

    it('allows verified external user to submit organizer application (F-07)', function () {
        $externalUser = User::factory()->external()->create([
            'institution_name' => 'Komunitas Pemrograman Jakarta',
        ]);

        $response = $this->actingAs($externalUser)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Mitra Komunitas Jakarta',
            'proposed_org_type' => OrganizationType::Lainnya->value,
            'reason' => 'Pihak mitra eksternal yang ingin berkolaborasi menyelenggarakan workshop mahasiswa.',
        ]);

        $response->assertRedirect(route('applications.create'))
            ->assertSessionHas('status', 'Pengajuanmu terkirim. Kami kabari lewat email.');

        $this->assertDatabaseHas('organizer_applications', [
            'user_id' => $externalUser->id,
            'proposed_org_name' => 'Mitra Komunitas Jakarta',
            'status' => ApplicationStatus::Pending->value,
        ]);
    });

    it('validates reason minimum length is 20 characters', function () {
        $user = User::factory()->umb()->create();

        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        $response = $this->actingAs($user)->from('/ajukan-penyelenggara')->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org->id,
            'reason' => 'Terlalu pendek',
        ]);

        $response->assertSessionHasErrors(['reason']);
    });

    it('denies submission when user already has a pending application (BR-17, FR-ORG-003, F-07)', function () {
        $user = User::factory()->umb()->create();

        OrganizerApplication::factory()->create([
            'user_id' => $user->id,
            'status' => ApplicationStatus::Pending,
        ]);

        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        // Policy create() returns false -> 403 Forbidden
        $response = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $org->id,
            'reason' => 'Mencoba membuat pengajuan kedua saat yang pertama masih pending.',
        ]);

        $response->assertForbidden();
    });

    it('enforces one-pending invariant in SubmitOrganizerApplication action with pessimistic lock', function () {
        $user = User::factory()->umb()->create();

        OrganizerApplication::factory()->create([
            'user_id' => $user->id,
            'status' => ApplicationStatus::Pending,
        ]);

        $action = app(SubmitOrganizerApplication::class);

        expect(fn () => $action->handle($user, [
            'mode' => 'new',
            'proposed_org_name' => 'Organisasi Cadangan',
            'proposed_org_type' => OrganizationType::Lainnya->value,
            'reason' => 'Alasan panjang lebih dari dua puluh karakter valid.',
        ]))->toThrow(ValidationException::class);
    });

    it('displays pending application count badge in superadmin sidebar (5.2, F-08)', function () {
        OrganizerApplication::factory()->count(3)->create([
            'status' => ApplicationStatus::Pending,
        ]);

        $superadmin = User::factory()->superadmin()->create();

        $response = $this->actingAs($superadmin)->get('/admin');

        $response->assertOk()
            ->assertSee('Pengajuan penyelenggara')
            ->assertSee('3');
    });

    it('rate limits application submission to 3 per day (F-07)', function () {
        $user = User::factory()->umb()->create();

        $orgs = Organization::factory()->count(4)->create([
            'status' => OrganizationStatus::Active,
        ]);

        // Kirim pengajuan ke-1
        $res1 = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $orgs[0]->id,
            'reason' => 'Pengajuan nomor satu yang memenuhi batas minimal karakter.',
        ]);
        $res1->assertRedirect();

        // Hapus pengajuan pending secara langsung agar lolos dari aturan satu-pending untuk tes rate limiter
        OrganizerApplication::query()->where('user_id', $user->id)->delete();

        // Kirim pengajuan ke-2
        $res2 = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $orgs[1]->id,
            'reason' => 'Pengajuan nomor dua yang memenuhi batas minimal karakter.',
        ]);
        $res2->assertRedirect();

        OrganizerApplication::query()->where('user_id', $user->id)->delete();

        // Kirim pengajuan ke-3
        $res3 = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $orgs[2]->id,
            'reason' => 'Pengajuan nomor tiga yang memenuhi batas minimal karakter.',
        ]);
        $res3->assertRedirect();

        OrganizerApplication::query()->where('user_id', $user->id)->delete();

        // Kirim pengajuan ke-4 (harus terkena HTTP 429 Too Many Requests)
        $res4 = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $orgs[3]->id,
            'reason' => 'Pengajuan nomor empat yang harus dibatasi oleh rate limiter.',
        ]);

        $res4->assertStatus(429);
    });
});
