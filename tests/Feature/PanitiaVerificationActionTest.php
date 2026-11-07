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
use App\Notifications\RegistrationRejectedNotification;
use App\Notifications\RegistrationRevisionRequestedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

describe('Step 9.4: Verification Actions (Approve, Revise, Reject, Logs, Notifications)', function () {

    if (! function_exists('createActionTestOrg')) {
        /**
         * Helper membuat organisasi dan panitia untuk pengujian aksi verifikasi.
         *
         * @return array{user: User, organization: Organization}
         */
        function createActionTestOrg(string $name = 'Himpunan Mahasiswa Informatika'): array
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

    test('guest tidak dapat melakukan aksi approve, revise, atau reject', function () {
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->for($event)->pending()->create();

        $this->post(route('organizer.registrations.approve', $registration))->assertRedirect(route('login'));
        $this->post(route('organizer.registrations.revise', $registration), ['review_note' => 'Bukti transfer tidak jelas.'])->assertRedirect(route('login'));
        $this->post(route('organizer.registrations.reject', $registration), ['review_note' => 'Tidak ada pembayaran masuk.'])->assertRedirect(route('login'));
    });

    test('peserta biasa atau user non-panitia ditolak dengan 403 Forbidden', function () {
        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $normalUser = User::factory()->umb()->create();

        $this->actingAs($normalUser)
            ->post(route('organizer.registrations.approve', $registration))
            ->assertForbidden();

        $this->actingAs($normalUser)
            ->post(route('organizer.registrations.revise', $registration), ['review_note' => 'Bukti transfer tidak jelas.'])
            ->assertForbidden();

        $this->actingAs($normalUser)
            ->post(route('organizer.registrations.reject', $registration), ['review_note' => 'Tidak ada pembayaran masuk.'])
            ->assertForbidden();
    });

    test('panitia dari organisasi lain ditolak dengan 403 Forbidden (isolasi IDOR)', function () {
        $dataA = createActionTestOrg('BEM Fakultas Ilmu Komputer');
        $dataB = createActionTestOrg('UKM Robotika');

        $eventA = Event::factory()->published()->paid(75000)->create(['organization_id' => $dataA['organization']->id]);
        $registrationA = Registration::factory()->for($eventA)->pending()->create();

        // Panitia B mencoba memverifikasi pendaftaran acara organisasi A
        $this->actingAs($dataB['user'])
            ->post(route('organizer.registrations.approve', $registrationA))
            ->assertForbidden();

        $this->actingAs($dataB['user'])
            ->post(route('organizer.registrations.revise', $registrationA), ['review_note' => 'Bukti transfer tidak jelas.'])
            ->assertForbidden();

        $this->actingAs($dataB['user'])
            ->post(route('organizer.registrations.reject', $registrationA), ['review_note' => 'Tidak ada pembayaran masuk.'])
            ->assertForbidden();
    });

    test('panitia yang ditangguhkan (suspended) dialihkan ke login', function () {
        $data = createActionTestOrg();
        $suspendedUser = User::factory()->suspended()->create();

        OrganizationMember::create([
            'organization_id' => $data['organization']->id,
            'user_id' => $suspendedUser->id,
            'role' => OrganizationRole::Staff,
        ]);

        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $this->actingAs($suspendedUser)
            ->post(route('organizer.registrations.approve', $registration))
            ->assertRedirect(route('login'));
    });

    test('panitia sah berhasil menyetujui pendaftaran berbayar (ApproveRegistration)', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $participant = User::factory()->umb()->create(['name' => 'Budi Peserta']);

        $registration = Registration::factory()
            ->for($event)
            ->for($participant)
            ->pending()
            ->create(['amount_due' => 50123, 'unique_code' => 123]);

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.approve', $registration));

        $response->assertRedirect(route('organizer.verification.index', ['event' => $event]));
        $response->assertSessionHas('success', 'Disetujui.');

        $registration->refresh();

        expect($registration->status)->toBe(RegistrationStatus::Confirmed)
            ->and($registration->verified_by)->toBe($data['user']->id)
            ->and($registration->verified_at)->not->toBeNull()
            ->and($registration->review_note)->toBeNull();

        // Verifikasi log transisi
        $this->assertDatabaseHas('registration_status_logs', [
            'registration_id' => $registration->id,
            'from_status' => RegistrationStatus::PendingVerification->value,
            'to_status' => RegistrationStatus::Confirmed->value,
            'actor_id' => $data['user']->id,
        ]);

        // Verifikasi notifikasi email M4 terkirim
        Notification::assertSentTo(
            $participant,
            RegistrationConfirmedNotification::class,
            function (RegistrationConfirmedNotification $notification) use ($registration, $event) {
                return $notification->registration->id === $registration->id
                    && $notification->event->id === $event->id;
            }
        );
    });

    test('superadmin dapat menyetujui pendaftaran organisasi mana pun', function () {
        Notification::fake();

        $data = createActionTestOrg('UKM Tari');
        $superadmin = User::factory()->umb()->superadmin()->create();

        $event = Event::factory()->published()->paid(30000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $this->actingAs($superadmin)
            ->post(route('organizer.registrations.approve', $registration))
            ->assertRedirect(route('organizer.verification.index', ['event' => $event]))
            ->assertSessionHas('success', 'Disetujui.');

        expect($registration->fresh()->status)->toBe(RegistrationStatus::Confirmed)
            ->and($registration->fresh()->verified_by)->toBe($superadmin->id);
    });

    test('auto-advance antrean mengarahkan ke item berikutnya setelah disetujui', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);

        $reg1 = Registration::factory()->for($event)->pending()->create();
        $reg2 = Registration::factory()->for($event)->pending()->create();

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.approve', $reg1), [
                'next_registration_id' => $reg2->id,
            ]);

        $response->assertRedirect(route('organizer.verification.index', [
            'event' => $event,
            'selected' => $reg2->id,
        ]));
    });

    test('aksi verifikasi dengan return_to=peserta kembali ke tabel peserta', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $reg = Registration::factory()->for($event)->pending()->create();

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.approve', $reg), [
                'return_to' => 'peserta',
            ]);

        $response->assertRedirect(route('organizer.registrations.index', $event));
        $response->assertSessionHas('success', 'Disetujui.');
    });

    test('minta revisi (RequestRevision) memerlukan catatan minimal 10 karakter', function () {
        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        // Tanpa catatan
        $this->actingAs($data['user'])
            ->post(route('organizer.registrations.revise', $registration), ['review_note' => ''])
            ->assertSessionHasErrors('review_note');

        // Catatan terlalu pendek (< 10 karakter)
        $this->actingAs($data['user'])
            ->post(route('organizer.registrations.revise', $registration), ['review_note' => 'Buram'])
            ->assertSessionHasErrors('review_note');
    });

    test('panitia berhasil meminta revisi bukti bayar dan mengirim email M5', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $participant = User::factory()->umb()->create();

        $registration = Registration::factory()
            ->for($event)
            ->for($participant)
            ->pending()
            ->create();

        $note = 'Bukti transfer terpotong, tolong unggah ulang struk lengkap.';

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.revise', $registration), [
                'review_note' => $note,
            ]);

        $response->assertRedirect(route('organizer.verification.index', ['event' => $event]));
        $response->assertSessionHas('success', 'Revisi diminta.');

        $registration->refresh();

        expect($registration->status)->toBe(RegistrationStatus::NeedsRevision)
            ->and($registration->verified_by)->toBe($data['user']->id)
            ->and($registration->verified_at)->not->toBeNull()
            ->and($registration->review_note)->toBe($note);

        // Verifikasi log transisi status
        $this->assertDatabaseHas('registration_status_logs', [
            'registration_id' => $registration->id,
            'from_status' => RegistrationStatus::PendingVerification->value,
            'to_status' => RegistrationStatus::NeedsRevision->value,
            'actor_id' => $data['user']->id,
            'note' => $note,
        ]);

        // Verifikasi notifikasi email M5
        Notification::assertSentTo(
            $participant,
            RegistrationRevisionRequestedNotification::class,
            function (RegistrationRevisionRequestedNotification $notification) use ($registration, $event, $note) {
                return $notification->registration->id === $registration->id
                    && $notification->event->id === $event->id
                    && $notification->reviewNote === $note;
            }
        );
    });

    test('tolak pendaftaran (RejectRegistration) memerlukan alasan minimal 10 karakter', function () {
        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $this->actingAs($data['user'])
            ->post(route('organizer.registrations.reject', $registration), ['review_note' => ''])
            ->assertSessionHasErrors('review_note');

        $this->actingAs($data['user'])
            ->post(route('organizer.registrations.reject', $registration), ['review_note' => 'Tolak!'])
            ->assertSessionHasErrors('review_note');
    });

    test('panitia berhasil menolak pendaftaran, melepas kode unik dan kuota, serta mengirim email M6', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $participant = User::factory()->umb()->create();

        $registration = Registration::factory()
            ->for($event)
            ->for($participant)
            ->pending()
            ->create(['unique_code' => 456, 'amount_due' => 50456]);

        $reason = 'Tidak ada mutasi pembayaran yang masuk sesuai nominal pendaftaran.';

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.reject', $registration), [
                'review_note' => $reason,
            ]);

        $response->assertRedirect(route('organizer.verification.index', ['event' => $event]));
        $response->assertSessionHas('success', 'Ditolak.');

        $registration->refresh();

        // BR-11: status final rejected, unique_code dilepas
        expect($registration->status)->toBe(RegistrationStatus::Rejected)
            ->and($registration->unique_code)->toBeNull()
            ->and($registration->verified_by)->toBe($data['user']->id)
            ->and($registration->review_note)->toBe($reason)
            ->and($registration->status->isActive())->toBeFalse();

        // Verifikasi log transisi status
        $this->assertDatabaseHas('registration_status_logs', [
            'registration_id' => $registration->id,
            'from_status' => RegistrationStatus::PendingVerification->value,
            'to_status' => RegistrationStatus::Rejected->value,
            'actor_id' => $data['user']->id,
        ]);

        // Verifikasi email M6 (RegistrationRejectedNotification)
        Notification::assertSentTo(
            $participant,
            RegistrationRejectedNotification::class,
            function (RegistrationRejectedNotification $notification) use ($registration, $event, $reason) {
                return $notification->registration->id === $registration->id
                    && $notification->event->id === $event->id
                    && $notification->reason === $reason;
            }
        );
    });

    test('panitia dapat menolak pendaftaran yang sedang berstatus needs_revision', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->needsRevision()->create();

        $reason = 'Batas waktu revisi telah habis dan tidak ada bukti baru.';

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.reject', $registration), [
                'review_note' => $reason,
            ]);

        $response->assertRedirect(route('organizer.verification.index', ['event' => $event]));
        $response->assertSessionHas('success', 'Ditolak.');

        expect($registration->fresh()->status)->toBe(RegistrationStatus::Rejected);
    });

    test('konflik dua panitia: jika sudah disetujui panitia lain maka menampilkan pesan alreadyProcessed', function () {
        Notification::fake();

        $data = createActionTestOrg();
        $otherPanitia = User::factory()->umb()->admin()->create(['name' => 'Panitia Pertama']);
        OrganizationMember::create([
            'organization_id' => $data['organization']->id,
            'user_id' => $otherPanitia->id,
            'role' => OrganizationRole::Staff,
        ]);

        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        // Panitia pertama menyetujui
        app(ApproveRegistration::class)->handle($registration, $otherPanitia);

        // Panitia kedua mencoba menyetujui lagi
        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.approve', $registration));

        $response->assertRedirect(route('organizer.verification.index', [$event, 'selected' => $registration->id]));
        $response->assertSessionHas('error');

        $errorMessage = session('error');
        expect($errorMessage)->toContain('Sudah diproses oleh Panitia Pertama');
    });

    test('transisi tidak sah (misal approve pada registrasi cancelled) ditangani dengan pesan ramah', function () {
        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->cancelled()->create();

        $response = $this->actingAs($data['user'])
            ->post(route('organizer.registrations.approve', $registration));

        $response->assertRedirect(route('organizer.verification.index', [$event, 'selected' => $registration->id]));
        $response->assertSessionHas('error', 'Status pendaftaran ini sudah berubah. Muat ulang halaman.');
    });

    test('tombol setujui pembayaran pada view verifikasi memiliki background mint dan teks yang terlihat jelas', function () {
        $data = createActionTestOrg();
        $event = Event::factory()->published()->paid(50000)->create(['organization_id' => $data['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $response = $this->actingAs($data['user'])
            ->get(route('organizer.verification.index', [$event, 'selected' => $registration->id]));

        $response->assertOk();
        $response->assertSee('Setujui Pembayaran');
        $response->assertSee('bg-mint-700');
        $response->assertSee('text-white');
    });
});
