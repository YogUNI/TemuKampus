<?php

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\User;
use App\Notifications\OrganizerApplicationApprovedNotification;
use App\Notifications\OrganizerApplicationRejectedNotification;
use Illuminate\Support\Facades\Notification;

describe('Sub-step 5.6 Test Alur Penuh Penyelenggara & Email M10/M11 (F-07, F-08, BR-17, Arch §7.6, Msg §4)', function () {

    it('executes full approval lifecycle for new organization: submit, pending lock, approve, promote to admin, send M10 email, and enter /panitia', function () {
        Notification::fake();

        // 1. User biasa (role: user, email terverifikasi, aktif)
        $user = User::factory()->umb()->create([
            'name' => 'Budi Mahasiswa',
            'email' => 'budi@example.test',
            'role' => Role::User,
        ]);
        expect($user->role)->toBe(Role::User);

        // 2. User mengajukan pendaftaran organisasi baru
        $submitRes = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Klub Robotika Cerdas UMB',
            'proposed_org_type' => OrganizationType::Ukm->value,
            'reason' => 'Kami adalah komunitas mahasiswa yang aktif mengembangkan robotika dan ingin mengadakan workshop kampus.',
        ]);

        $submitRes->assertRedirect('/ajukan-penyelenggara')
            ->assertSessionHas('status');

        $application = OrganizerApplication::query()
            ->where('user_id', $user->id)
            ->first();

        expect($application)->not->toBeNull()
            ->and($application->status)->toBe(ApplicationStatus::Pending)
            ->and($application->proposed_org_name)->toBe('Klub Robotika Cerdas UMB');

        // 3. Invariant: Satu pending per user (BR-17, FR-ORG-003)
        // User tidak bisa mengajukan lagi saat masih ada pengajuan pending (403 Forbidden via OrganizerApplicationPolicy)
        $duplicateRes = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Klub Lain Lagi',
            'proposed_org_type' => OrganizationType::Ukm->value,
            'reason' => 'Mencoba mengajukan organisasi kedua saat yang pertama masih pending.',
        ]);
        $duplicateRes->assertForbidden();
        expect(OrganizerApplication::query()->where('user_id', $user->id)->count())->toBe(1);

        // 4. Superadmin meninjau dan menyetujui pengajuan
        $superadmin = User::factory()->superadmin()->create();

        $approveRes = $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui", [
            'name' => 'Klub Robotika Cerdas UMB',
            'type' => OrganizationType::Ukm->value,
        ]);

        $approveRes->assertRedirect('/admin/pengajuan')
            ->assertSessionHas('status');

        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::Approved)
            ->and($application->reviewed_by)->toBe($superadmin->id)
            ->and($application->reviewed_at)->not->toBeNull();

        // 5. Verifikasi efek persetujuan (ARCHITECTURE §7.6):
        // (a) Organisasi baru terbuat dengan slug unik dan status aktif
        $createdOrg = Organization::query()
            ->where('name', 'Klub Robotika Cerdas UMB')
            ->first();

        expect($createdOrg)->not->toBeNull()
            ->and($createdOrg->status)->toBe(OrganizationStatus::Active)
            ->and($createdOrg->slug)->toBe('klub-robotika-cerdas-umb');

        // (b) User menjadi anggota organisasi dengan peran owner
        $membership = OrganizationMember::query()
            ->where('organization_id', $createdOrg->id)
            ->where('user_id', $user->id)
            ->first();

        expect($membership)->not->toBeNull()
            ->and($membership->role)->toBe(OrganizationRole::Owner);

        // (c) Role user naik dari user menjadi admin
        $user->refresh();
        expect($user->role)->toBe(Role::Admin)
            ->and($user->isOwnerOf($createdOrg))->toBeTrue();

        // 6. Verifikasi pengiriman Email M10
        Notification::assertSentTo(
            $user,
            OrganizerApplicationApprovedNotification::class,
            function (OrganizerApplicationApprovedNotification $notification) use ($user) {
                $mail = $notification->toMail($user);

                expect($mail->subject)->toBe('Kamu sekarang penyelenggara Klub Robotika Cerdas UMB')
                    ->and($mail->actionText)->toBe('Buka panel panitia')
                    ->and($mail->actionUrl)->toBe(route('panitia.events.create'));

                $rendered = (string) $mail->render();
                expect($rendered)->toContain('Klub Robotika Cerdas UMB')
                    ->and($rendered)->toContain('disetujui oleh admin TemuKampus')
                    ->and($rendered)->toContain('Buka panel panitia')
                    ->and($rendered)->toContain('admin@temukampus.test');

                return true;
            }
        );

        // 7. Selesai bila: user sekarang dapat masuk /panitia dan mengakses panel panitia
        $panitiaRes = $this->actingAs($user)->get('/panitia');
        $panitiaRes->assertOk()
            ->assertSee('Klub Robotika Cerdas UMB');

        $createEventRes = $this->actingAs($user)->get('/panitia/acara/buat');
        $createEventRes->assertOk()
            ->assertSee('Klub Robotika Cerdas UMB');
    });

    it('approves application to join existing organization by assigning staff role to applicant', function () {
        Notification::fake();

        $existingOrg = Organization::factory()->create([
            'name' => 'HIMA Sistem Informasi',
            'slug' => 'hima-si',
            'type' => OrganizationType::Hima,
            'status' => OrganizationStatus::Active,
        ]);

        $applicant = User::factory()->umb()->create([
            'role' => Role::User,
        ]);

        $this->actingAs($applicant)->post('/ajukan-penyelenggara', [
            'mode' => 'existing',
            'organization_id' => $existingOrg->id,
            'reason' => 'Saya adalah pengurus divisi publikasi HIMA SI periode 2026.',
        ])->assertRedirect('/ajukan-penyelenggara');

        $application = OrganizerApplication::query()->where('user_id', $applicant->id)->first();
        expect($application->status)->toBe(ApplicationStatus::Pending);

        $superadmin = User::factory()->superadmin()->create();

        // Superadmin menyetujui
        $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/setujui")
            ->assertRedirect('/admin/pengajuan');

        $applicant->refresh();

        // Role naik ke admin, peran di organisasi adalah staff (bukan owner)
        expect($applicant->role)->toBe(Role::Admin);

        $member = OrganizationMember::query()
            ->where('organization_id', $existingOrg->id)
            ->where('user_id', $applicant->id)
            ->first();

        expect($member)->not->toBeNull()
            ->and($member->role)->toBe(OrganizationRole::Staff);

        // M10 dikirim dengan nama organisasi yang ada
        Notification::assertSentTo(
            $applicant,
            OrganizerApplicationApprovedNotification::class,
            function (OrganizerApplicationApprovedNotification $notification) use ($applicant, $existingOrg) {
                $mail = $notification->toMail($applicant);
                expect($mail->subject)->toBe("Kamu sekarang penyelenggara {$existingOrg->name}");

                return true;
            }
        );
    });

    it('executes full rejection lifecycle: submit, reject with note, send M11 email, and allow re-application', function () {
        Notification::fake();

        $user = User::factory()->umb()->create([
            'role' => Role::User,
        ]);

        // 1. Ajukan
        $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Komunitas Belajar Python',
            'proposed_org_type' => OrganizationType::Lainnya->value,
            'reason' => 'Mau bikin event webinar seputar pemrograman python.',
        ])->assertRedirect('/ajukan-penyelenggara');

        $application = OrganizerApplication::query()->where('user_id', $user->id)->first();
        expect($application->status)->toBe(ApplicationStatus::Pending);

        $superadmin = User::factory()->superadmin()->create();

        // 2. Reject wajib catatan 10-500 karakter (F-08)
        // Tanpa catatan -> gagal validasi
        $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/tolak", [
            'review_note' => '',
        ])->assertSessionHasErrors(['review_note']);

        // Catatan terlalu pendek (< 10 karakter) -> gagal validasi
        $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/tolak", [
            'review_note' => 'Pendek',
        ])->assertSessionHasErrors(['review_note']);

        // Catatan valid
        $note = 'Data organisasi belum jelas. Mohon lampirkan struktur kepengurusan dan surat rekomendasi fakultas.';
        $this->actingAs($superadmin)->post("/admin/pengajuan/{$application->id}/tolak", [
            'review_note' => $note,
        ])->assertRedirect('/admin/pengajuan');

        $application->refresh();
        expect($application->status)->toBe(ApplicationStatus::Rejected)
            ->and($application->review_note)->toBe($note)
            ->and($application->reviewed_by)->toBe($superadmin->id);

        // Role user TIDAK naik (tetap user)
        $user->refresh();
        expect($user->role)->toBe(Role::User);

        // 3. Verifikasi pengiriman Email M11
        Notification::assertSentTo(
            $user,
            OrganizerApplicationRejectedNotification::class,
            function (OrganizerApplicationRejectedNotification $notification) use ($user, $note) {
                $mail = $notification->toMail($user);

                expect($mail->subject)->toBe('Pengajuan penyelenggara belum disetujui')
                    ->and($mail->actionText)->toBe('Ajukan lagi')
                    ->and($mail->actionUrl)->toBe(route('applications.create'));

                $rendered = (string) $mail->render();
                expect($rendered)->toContain($note)
                    ->and($rendered)->toContain('belum dapat disetujui')
                    ->and($rendered)->toContain('admin@temukampus.test');

                return true;
            }
        );

        // 4. User melihat kartu ditolak di halaman pengajuan
        $pageRes = $this->actingAs($user)->get('/ajukan-penyelenggara');
        $pageRes->assertOk()
            ->assertSee('Pengajuan Sebelumnya Belum Dapat Disetujui')
            ->assertSee($note);

        // 5. User dapat mengajukan kembali (re-apply) setelah ditolak (F-07, 5.6)
        $reapplyRes = $this->actingAs($user)->post('/ajukan-penyelenggara', [
            'mode' => 'new',
            'proposed_org_name' => 'Komunitas Python UMB Resmi',
            'proposed_org_type' => OrganizationType::Ukm->value,
            'reason' => 'Berikut penjelasan lengkap mengenai struktur kepengurusan resmi dengan pembina dosen FASILKOM.',
        ]);

        $reapplyRes->assertRedirect('/ajukan-penyelenggara')
            ->assertSessionHas('status');

        // Pengajuan baru berhasil dibuat berstatus pending
        $newApplication = OrganizerApplication::query()
            ->where('user_id', $user->id)
            ->where('status', ApplicationStatus::Pending)
            ->first();

        expect($newApplication)->not->toBeNull()
            ->and($newApplication->proposed_org_name)->toBe('Komunitas Python UMB Resmi');
    });

    it('forbids non-superadmin users from approving or rejecting applications (403)', function () {
        $application = OrganizerApplication::factory()->create([
            'status' => ApplicationStatus::Pending,
        ]);

        $regularUser = User::factory()->umb()->create(['role' => Role::User]);
        $panitiaAdmin = User::factory()->umb()->admin()->create();

        // Regular user ditolak
        $this->actingAs($regularUser)
            ->post("/admin/pengajuan/{$application->id}/setujui")
            ->assertForbidden();

        $this->actingAs($regularUser)
            ->post("/admin/pengajuan/{$application->id}/tolak", ['review_note' => 'Catatan tolak dari user'])
            ->assertForbidden();

        // Panitia non-superadmin ditolak
        $this->actingAs($panitiaAdmin)
            ->post("/admin/pengajuan/{$application->id}/setujui")
            ->assertForbidden();

        $this->actingAs($panitiaAdmin)
            ->post("/admin/pengajuan/{$application->id}/tolak", ['review_note' => 'Catatan tolak dari panitia'])
            ->assertForbidden();

        // Status pengajuan tidak berubah
        expect($application->fresh()->status)->toBe(ApplicationStatus::Pending);
    });

    it('ensures review action is idempotent and prevents double approval', function () {
        $application = OrganizerApplication::factory()->approved()->create();
        $superadmin = User::factory()->superadmin()->create();

        // Mencoba menyetujui pengajuan yang sudah diproses
        $response = $this->actingAs($superadmin)
            ->post("/admin/pengajuan/{$application->id}/setujui");

        $response->assertSessionHasErrors(['application']);
    });

});
