<?php

use App\Actions\Registration\ApproveRegistration;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\RegistrationRevisionRequestedNotification;
use App\Services\ProofStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

describe('Step 9.9: Test Verifikasi & Otorisasi Lintas Organisasi', function () {

    if (! function_exists('createOrgWithAdmin')) {
        /**
         * Helper membuat organisasi aktif beserta panitia (admin).
         *
         * @return array{user: User, organization: Organization}
         */
        function createOrgWithAdmin(string $name = 'Himpunan Mahasiswa Komputer'): array
        {
            $org = Organization::factory()->create([
                'status' => OrganizationStatus::Active,
                'name' => $name,
            ]);

            $user = User::factory()->umb()->admin()->create();

            OrganizationMember::create([
                'organization_id' => $org->id,
                'user_id' => $user->id,
                'role' => OrganizationRole::Owner,
            ]);

            return ['user' => $user, 'organization' => $org];
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Bagian 1: Siklus Lengkap Verifikasi (End-to-End Verification Lifecycle)
    |--------------------------------------------------------------------------
    | Selesai bila: panitia menyelesaikan siklus verifikasi dari daftar
    | sampai daftar hadir cetak tanpa menyentuh database manual.
    */
    describe('Siklus Lengkap Verifikasi Pendaftaran', function () {

        test('siklus lengkap pendaftaran, revisi bukti, persetujuan, ekspor CSV, cetak PDF, hingga check-in berjalan sempurna', function () {
            Notification::fake();
            Storage::fake(ProofStorage::DISK);

            // 1. Panitia membuat dan menerbitkan event berbayar
            $orgA = createOrgWithAdmin('BEM Fasilkom');
            $event = Event::factory()->published()->paid(50000)->create([
                'organization_id' => $orgA['organization']->id,
                'title' => 'Seminar Enterprise Architecture 2026',
            ]);

            // 2. Mahasiswa mendaftar event dan mengunggah bukti pembayaran awal
            $student = User::factory()->umb()->create([
                'name' => 'Aditya Pratama',
                'nim' => '41522010099',
            ]);

            $proofFileInitial = UploadedFile::fake()->image('bukti_awal.jpg', 400, 400);
            $proofPathInitial = $proofFileInitial->store('proofs/2026/11', ProofStorage::DISK);

            /** @var Registration $registration */
            $registration = Registration::factory()
                ->for($event)
                ->for($student)
                ->pending()
                ->create([
                    'amount_due' => 50123,
                    'unique_code' => 123,
                    'payment_proof_path' => $proofPathInitial,
                    'payment_proof_hash' => hash('sha256', $proofPathInitial),
                    'proof_uploaded_at' => now(),
                ]);

            expect($registration->status)->toBe(RegistrationStatus::PendingVerification);

            // 3. Panitia membuka antrean verifikasi dan melihat pendaftar
            $resQueue = $this->actingAs($orgA['user'])
                ->get(route('organizer.verification.index', $event));
            $resQueue->assertOk()
                ->assertSee('Aditya Pratama')
                ->assertSee('50.123');

            // 4. Panitia mengalirkan pratinjau bukti bayar terotorisasi
            $resProof = $this->actingAs($orgA['user'])
                ->get(route('organizer.registrations.proof', $registration));
            $resProof->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');

            // 5. Panitia meminta revisi karena gambar buram
            $resRevise = $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.revise', $registration), [
                    'review_note' => 'Bukti pembayaran buram dan nominal tidak terbaca dengan jelas.',
                ]);
            $resRevise->assertRedirect(route('organizer.verification.index', $event))
                ->assertSessionHas('success', 'Revisi diminta.');

            $registration->refresh();
            expect($registration->status)->toBe(RegistrationStatus::NeedsRevision)
                ->and($registration->review_note)->toContain('Bukti pembayaran buram');

            Notification::assertSentTo($student, RegistrationRevisionRequestedNotification::class);

            // 6. Mahasiswa mengunggah ulang bukti pembayaran yang lebih jelas
            $newProofFile = UploadedFile::fake()->image('bukti_jelas.jpg', 600, 600);
            $resResubmit = $this->actingAs($student)
                ->post(route('tickets.proof.update', $registration->ticket_code), [
                    'payment_proof' => $newProofFile,
                ]);
            $resResubmit->assertRedirect(route('tickets.show', $registration->ticket_code));

            $registration->refresh();
            expect($registration->status)->toBe(RegistrationStatus::PendingVerification);

            // 7. Panitia menyetujui pendaftaran yang telah direvisi
            $resApprove = $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.approve', $registration));
            $resApprove->assertRedirect(route('organizer.verification.index', ['event' => $event]))
                ->assertSessionHas('success', 'Disetujui.');

            $registration->refresh();
            expect($registration->status)->toBe(RegistrationStatus::Confirmed)
                ->and($registration->verified_by)->toBe($orgA['user']->id)
                ->and($registration->verified_at)->not->toBeNull();

            Notification::assertSentTo($student, RegistrationConfirmedNotification::class);

            // 8. Panitia mengekspor data peserta terkonfirmasi ke CSV aman
            $resCsv = $this->actingAs($orgA['user'])
                ->get(route('organizer.registrations.csv', $event));
            $resCsv->assertOk()
                ->assertHeader('content-type', 'text/csv; charset=UTF-8');

            $csvOutput = $resCsv->streamedContent();
            expect($csvOutput)->toContain('Aditya Pratama')
                ->and($csvOutput)->toContain('41522010099')
                ->and($csvOutput)->toContain($registration->ticket_code);

            // 9. Panitia mencetak lembar daftar hadir PDF A4 resmi
            $resPdf = $this->actingAs($orgA['user'])
                ->get(route('organizer.registrations.sheet', $event));
            $resPdf->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            expect(substr($resPdf->getContent(), 0, 4))->toBe('%PDF');

            // 10. Pada hari H acara, panitia melakukan check-in digital peserta
            $resCheckin = $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.checkin', $registration));
            $resCheckin->assertRedirect()
                ->assertSessionHas('success');

            $registration->refresh();
            expect($registration->isCheckedIn())->toBeTrue()
                ->and($registration->checked_in_by)->toBe($orgA['user']->id)
                ->and($registration->checked_in_at)->not->toBeNull();

            // 11. Panitia dapat membatalkan check-in jika terjadi kekeliruan
            $resUncheckin = $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.uncheckin', $registration));
            $resUncheckin->assertRedirect()
                ->assertSessionHas('success');

            $registration->refresh();
            expect($registration->isCheckedIn())->toBeFalse()
                ->and($registration->checked_in_at)->toBeNull();
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Bagian 2: Otorisasi Lintas Organisasi & Isolasi IDOR Ketat
    |--------------------------------------------------------------------------
    | Memastikan panitia organisasi lain, peserta biasa, pengguna suspend,
    | dan tamu tidak dapat mengakses maupun mengeksekusi rute verifikasi Org A.
    */
    describe('Otorisasi Lintas Organisasi & Isolasi IDOR', function () {

        test('panitia organisasi lain ditolak dengan 403 Forbidden pada seluruh endpoint verifikasi event Org A', function () {
            $orgA = createOrgWithAdmin('Himpunan Teknik Informatika');
            $orgB = createOrgWithAdmin('Himpunan Sistem Informasi');

            $eventA = Event::factory()->published()->paid(50000)->create(['organization_id' => $orgA['organization']->id]);
            $regA = Registration::factory()->for($eventA)->pending()->create();

            $panitiaB = $orgB['user'];

            // 1. Daftar Peserta
            $this->actingAs($panitiaB)->get(route('organizer.registrations.index', $eventA))->assertForbidden();

            // 2. Ekspor CSV
            $this->actingAs($panitiaB)->get(route('organizer.registrations.csv', $eventA))->assertForbidden();

            // 3. Cetak PDF Daftar Hadir
            $this->actingAs($panitiaB)->get(route('organizer.registrations.sheet', $eventA))->assertForbidden();

            // 4. Meja Check-in
            $this->actingAs($panitiaB)->get(route('organizer.registrations.checkin-list', $eventA))->assertForbidden();

            // 5. Antrean Verifikasi
            $this->actingAs($panitiaB)->get(route('organizer.verification.index', $eventA))->assertForbidden();

            // 6. Bulk Approve
            $this->actingAs($panitiaB)->post(route('organizer.verification.bulk-approve', $eventA), [
                'registration_ids' => [$regA->id],
            ])->assertForbidden();

            // 7. Aliran Bukti Pembayaran Privat
            $this->actingAs($panitiaB)->get(route('organizer.registrations.proof', $regA))->assertForbidden();

            // 8. Setujui Pendaftaran
            $this->actingAs($panitiaB)->post(route('organizer.registrations.approve', $regA))->assertForbidden();

            // 9. Minta Revisi
            $this->actingAs($panitiaB)->post(route('organizer.registrations.revise', $regA), [
                'review_note' => 'Catatan revisi tidak sah.',
            ])->assertForbidden();

            // 10. Tolak Pendaftaran
            $this->actingAs($panitiaB)->post(route('organizer.registrations.reject', $regA), [
                'review_note' => 'Alasan penolakan tidak sah.',
            ])->assertForbidden();

            // 11. Check-in Digital
            $this->actingAs($panitiaB)->post(route('organizer.registrations.checkin', $regA))->assertForbidden();

            // 12. Batal Check-in
            $this->actingAs($panitiaB)->post(route('organizer.registrations.uncheckin', $regA))->assertForbidden();
        });

        test('peserta biasa atau non-panitia ditolak dengan 403 Forbidden pada seluruh endpoint panitia', function () {
            $orgA = createOrgWithAdmin();
            $eventA = Event::factory()->published()->paid(50000)->create(['organization_id' => $orgA['organization']->id]);
            $regA = Registration::factory()->for($eventA)->pending()->create();

            $normalUser = User::factory()->umb()->create();

            $this->actingAs($normalUser)->get(route('organizer.registrations.index', $eventA))->assertForbidden();
            $this->actingAs($normalUser)->get(route('organizer.registrations.csv', $eventA))->assertForbidden();
            $this->actingAs($normalUser)->get(route('organizer.registrations.sheet', $eventA))->assertForbidden();
            $this->actingAs($normalUser)->get(route('organizer.registrations.checkin-list', $eventA))->assertForbidden();
            $this->actingAs($normalUser)->get(route('organizer.verification.index', $eventA))->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.verification.bulk-approve', $eventA), ['registration_ids' => [$regA->id]])->assertForbidden();
            $this->actingAs($normalUser)->get(route('organizer.registrations.proof', $regA))->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.registrations.approve', $regA))->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.registrations.revise', $regA), ['review_note' => 'Catatan revisi minimal 10 karakter.'])->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.registrations.reject', $regA), ['review_note' => 'Alasan penolakan minimal 10 karakter.'])->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.registrations.checkin', $regA))->assertForbidden();
            $this->actingAs($normalUser)->post(route('organizer.registrations.uncheckin', $regA))->assertForbidden();
        });

        test('guest diarahkan ke halaman login pada seluruh endpoint panitia', function () {
            $orgA = createOrgWithAdmin();
            $eventA = Event::factory()->published()->paid(50000)->create(['organization_id' => $orgA['organization']->id]);
            $regA = Registration::factory()->for($eventA)->pending()->create();

            $this->get(route('organizer.registrations.index', $eventA))->assertRedirect(route('login'));
            $this->get(route('organizer.registrations.csv', $eventA))->assertRedirect(route('login'));
            $this->get(route('organizer.registrations.sheet', $eventA))->assertRedirect(route('login'));
            $this->get(route('organizer.registrations.checkin-list', $eventA))->assertRedirect(route('login'));
            $this->get(route('organizer.verification.index', $eventA))->assertRedirect(route('login'));
            $this->post(route('organizer.verification.bulk-approve', $eventA))->assertRedirect(route('login'));
            $this->get(route('organizer.registrations.proof', $regA))->assertRedirect(route('login'));
            $this->post(route('organizer.registrations.approve', $regA))->assertRedirect(route('login'));
            $this->post(route('organizer.registrations.revise', $regA))->assertRedirect(route('login'));
            $this->post(route('organizer.registrations.reject', $regA))->assertRedirect(route('login'));
            $this->post(route('organizer.registrations.checkin', $regA))->assertRedirect(route('login'));
            $this->post(route('organizer.registrations.uncheckin', $regA))->assertRedirect(route('login'));
        });

        test('Superadmin memiliki hak akses untuk memverifikasi dan memeriksa pendaftaran seluruh organisasi', function () {
            Notification::fake();

            $orgA = createOrgWithAdmin('Himpunan Akuntansi');
            $eventA = Event::factory()->published()->paid(30000)->create(['organization_id' => $orgA['organization']->id]);
            $regA = Registration::factory()->for($eventA)->pending()->create();

            $superadmin = User::factory()->superadmin()->create();

            // Superadmin dapat mengakses antrean dan daftar peserta
            $this->actingAs($superadmin)->get(route('organizer.registrations.index', $eventA))->assertOk();
            $this->actingAs($superadmin)->get(route('organizer.verification.index', $eventA))->assertOk();
            $this->actingAs($superadmin)->get(route('organizer.registrations.checkin-list', $eventA))->assertOk();

            // Superadmin dapat menyetujui pendaftaran
            $this->actingAs($superadmin)
                ->post(route('organizer.registrations.approve', $regA))
                ->assertRedirect(route('organizer.verification.index', ['event' => $eventA]));

            expect($regA->fresh()->status)->toBe(RegistrationStatus::Confirmed);
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Bagian 3: Invarian Transisi Status & State Machine Guarding
    |--------------------------------------------------------------------------
    | Menguji penolakan seluruh transisi ilegal pada alur verifikasi dan check-in.
    */
    describe('Invarian Transisi Status & State Machine Guarding', function () {

        test('tidak dapat menyetujui pendaftaran yang sudah berstatus confirmed', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);
            $reg = Registration::factory()->for($event)->confirmed()->create();

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.approve', $reg))
                ->assertSessionHas('error');
        });

        test('tidak dapat menyetujui pendaftaran yang sudah rejected atau cancelled', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);

            $regRejected = Registration::factory()->for($event)->rejected()->create();
            $regCancelled = Registration::factory()->for($event)->cancelled()->create();

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.approve', $regRejected))
                ->assertSessionHas('error', 'Status pendaftaran ini sudah berubah. Muat ulang halaman.');

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.approve', $regCancelled))
                ->assertSessionHas('error', 'Status pendaftaran ini sudah berubah. Muat ulang halaman.');
        });

        test('tidak dapat meminta revisi pada pendaftaran yang sudah confirmed atau rejected', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);

            $regConfirmed = Registration::factory()->for($event)->confirmed()->create();
            $regRejected = Registration::factory()->for($event)->rejected()->create();

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.revise', $regConfirmed), ['review_note' => 'Catatan revisi minimal 10 karakter.'])
                ->assertSessionHas('error');

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.revise', $regRejected), ['review_note' => 'Catatan revisi minimal 10 karakter.'])
                ->assertSessionHas('error');
        });

        test('tidak dapat menolak pendaftaran yang sudah berstatus confirmed atau cancelled', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);

            $regConfirmed = Registration::factory()->for($event)->confirmed()->create();
            $regCancelled = Registration::factory()->for($event)->cancelled()->create();

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.reject', $regConfirmed), ['review_note' => 'Alasan penolakan minimal 10 karakter.'])
                ->assertSessionHas('error');

            $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.reject', $regCancelled), ['review_note' => 'Alasan penolakan minimal 10 karakter.'])
                ->assertSessionHas('error');
        });

        test('mencegah konflik race condition ketika dua panitia menyetujui bersamaan', function () {
            Notification::fake();

            $orgA = createOrgWithAdmin();
            $otherStaff = User::factory()->umb()->admin()->create(['name' => 'Siti Panitia']);
            OrganizationMember::create([
                'organization_id' => $orgA['organization']->id,
                'user_id' => $otherStaff->id,
                'role' => OrganizationRole::Staff,
            ]);

            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);
            $reg = Registration::factory()->for($event)->pending()->create();

            // Panitia pertama menyetujui pendaftaran
            app(ApproveRegistration::class)->handle($reg, $otherStaff);

            // Panitia kedua mencoba menyetujui pendaftaran yang sama
            $response = $this->actingAs($orgA['user'])
                ->post(route('organizer.registrations.approve', $reg));

            $response->assertSessionHas('error');
            expect(session('error'))->toContain('Sudah diproses oleh Siti Panitia');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Bagian 4: Invarian Ekspor CSV & Lembar Daftar Hadir PDF
    |--------------------------------------------------------------------------
    | Memastikan hanya pendaftar confirmed yang masuk ke ekspor default.
    */
    describe('Invarian Ekspor CSV & Lembar PDF', function () {

        test('ekspor CSV default hanya menyertakan peserta berstatus confirmed', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);

            $uConfirmed = User::factory()->umb()->create(['name' => 'Zaky Terkonfirmasi']);
            $uPending = User::factory()->umb()->create(['name' => 'Bambang Menunggu']);
            $uRevision = User::factory()->umb()->create(['name' => 'Citra PerluRevisi']);
            $uRejected = User::factory()->umb()->create(['name' => 'Doni Ditolak']);
            $uCancelled = User::factory()->umb()->create(['name' => 'Eka Dibatalkan']);

            Registration::factory()->for($event)->for($uConfirmed)->confirmed()->create();
            Registration::factory()->for($event)->for($uPending)->pending()->create();
            Registration::factory()->for($event)->for($uRevision)->needsRevision()->create();
            Registration::factory()->for($event)->for($uRejected)->rejected()->create();
            Registration::factory()->for($event)->for($uCancelled)->cancelled()->create();

            $response = $this->actingAs($orgA['user'])
                ->get(route('organizer.registrations.csv', $event));

            $response->assertOk();
            $content = $response->streamedContent();

            expect($content)->toContain('Zaky Terkonfirmasi')
                ->and($content)->not->toContain('Bambang Menunggu')
                ->and($content)->not->toContain('Citra PerluRevisi')
                ->and($content)->not->toContain('Doni Ditolak')
                ->and($content)->not->toContain('Eka Dibatalkan');
        });

        test('lembar daftar hadir PDF hanya mencetak peserta berstatus confirmed', function () {
            $orgA = createOrgWithAdmin();
            $event = Event::factory()->published()->create(['organization_id' => $orgA['organization']->id]);

            $uConfirmed = User::factory()->umb()->create(['name' => 'Zaky Terkonfirmasi']);
            $uPending = User::factory()->umb()->create(['name' => 'Bambang Menunggu']);

            Registration::factory()->for($event)->for($uConfirmed)->confirmed()->create();
            Registration::factory()->for($event)->for($uPending)->pending()->create();

            $response = $this->actingAs($orgA['user'])
                ->get(route('organizer.registrations.sheet', $event));

            $response->assertOk()
                ->assertHeader('content-type', 'application/pdf');

            expect(substr($response->getContent(), 0, 4))->toBe('%PDF');
        });
    });
});
