<?php

use App\Actions\Registration\BulkApproveRegistrations;
use App\Actions\Registration\CancelCheckIn;
use App\Actions\Registration\CheckInParticipant;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Livewire\Panitia\CheckInList;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

uses(RefreshDatabase::class);

describe('Step 9.8: Digital Check-in, Bulk Approve & Verification Shortcuts (F-26 v1.5, F-28)', function () {

    if (! function_exists('createCheckInTestOrg')) {
        /**
         * Helper membuat organisasi dan panitia.
         *
         * @return array{user: User, organization: Organization}
         */
        function createCheckInTestOrg(string $name = 'Himpunan Mahasiswa Sistem Informasi'): array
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

    test('CheckInParticipant berhasil mencatat kehadiran dan log status', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $participant = User::factory()->umb()->create();
        $registration = Registration::factory()->for($event)->for($participant)->confirmed()->create();

        $action = app(CheckInParticipant::class);
        $updated = $action->handle($registration, $orgData['user']);

        expect($updated->checked_in_at)->not->toBeNull()
            ->and($updated->checked_in_by)->toBe($orgData['user']->id);

        $log = RegistrationStatusLog::where('registration_id', $registration->id)->latest('id')->first();
        expect($log)->not->toBeNull()
            ->and($log->actor_id)->toBe($orgData['user']->id)
            ->and($log->note)->toContain('Check-in kehadiran digital');
    });

    test('CheckInParticipant menolak dobel check-in dengan pesan waktu dan petugas', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $participant = User::factory()->umb()->create();
        $registration = Registration::factory()->for($event)->for($participant)->checkedIn()->create([
            'checked_in_by' => $orgData['user']->id,
        ]);

        $action = app(CheckInParticipant::class);

        expect(fn () => $action->handle($registration, $orgData['user']))
            ->toThrow(RegistrationException::class, 'Peserta sudah check-in pada pukul');
    });

    test('CheckInParticipant menolak peserta yang belum berstatus terkonfirmasi', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $registration = Registration::factory()->for($event)->pending()->create();

        $action = app(CheckInParticipant::class);

        expect(fn () => $action->handle($registration, $orgData['user']))
            ->toThrow(RegistrationException::class, 'Hanya pendaftaran dengan status Terkonfirmasi yang dapat melakukan check-in');
    });

    test('CancelCheckIn mereset waktu kehadiran dan mencatat log pembatalan', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $registration = Registration::factory()->for($event)->checkedIn()->create([
            'checked_in_by' => $orgData['user']->id,
        ]);

        $action = app(CancelCheckIn::class);
        $updated = $action->handle($registration, $orgData['user']);

        expect($updated->checked_in_at)->toBeNull()
            ->and($updated->checked_in_by)->toBeNull();

        $log = RegistrationStatusLog::where('registration_id', $registration->id)->latest('id')->first();
        expect($log)->not->toBeNull()
            ->and($log->actor_id)->toBe($orgData['user']->id)
            ->and($log->note)->toContain('Pembatalan check-in');
    });

    test('CancelCheckIn menolak pendaftaran yang belum pernah check-in', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $registration = Registration::factory()->for($event)->confirmed()->create([
            'checked_in_at' => null,
            'checked_in_by' => null,
        ]);

        $action = app(CancelCheckIn::class);

        expect(fn () => $action->handle($registration, $orgData['user']))
            ->toThrow(RegistrationException::class, 'Pendaftaran ini belum melakukan check-in');
    });

    test('BulkApproveRegistrations menyetujui semua pendaftaran pending terpilih dalam satu transaksi', function () {
        Notification::fake();

        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);

        $reg1 = Registration::factory()->for($event)->pending()->create();
        $reg2 = Registration::factory()->for($event)->pending()->create();
        $reg3 = Registration::factory()->for($event)->confirmed()->create(); // sudah confirmed, harus dilewati

        $action = app(BulkApproveRegistrations::class);
        $result = $action->handle($event, [$reg1->id, $reg2->id, $reg3->id], $orgData['user']);

        expect($result['approved_count'])->toBe(2)
            ->and($result['skipped_count'])->toBe(1);

        expect($reg1->fresh()->status)->toBe(RegistrationStatus::Confirmed)
            ->and($reg1->fresh()->verified_by)->toBe($orgData['user']->id)
            ->and($reg2->fresh()->status)->toBe(RegistrationStatus::Confirmed);

        Notification::assertSentTo($reg1->user, RegistrationConfirmedNotification::class);
        Notification::assertSentTo($reg2->user, RegistrationConfirmedNotification::class);
    });

    test('panitia dapat mengakses halaman meja check-in digital', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);

        $response = $this->actingAs($orgData['user'])
            ->get(route('organizer.registrations.checkin-list', $event));

        $response->assertOk()
            ->assertSee('Check-in Kehadiran Digital')
            ->assertSee($event->title);
    });

    test('peserta biasa atau organisasi lain ditolak saat membuka check-in', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);

        $normalUser = User::factory()->umb()->create();
        $foreignOrg = createCheckInTestOrg('UKM Teater');

        $this->actingAs($normalUser)
            ->get(route('organizer.registrations.checkin-list', $event))
            ->assertForbidden();

        $this->actingAs($foreignOrg['user'])
            ->get(route('organizer.registrations.checkin-list', $event))
            ->assertForbidden();
    });

    test('endpoint HTTP check-in dan uncheck-in bekerja untuk panitia', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $registration = Registration::factory()->for($event)->confirmed()->create();

        // 1. Check-in
        $this->actingAs($orgData['user'])
            ->from(route('organizer.registrations.checkin-list', $event))
            ->post(route('organizer.registrations.checkin', $registration))
            ->assertRedirect(route('organizer.registrations.checkin-list', $event))
            ->assertSessionHas('success');

        expect($registration->fresh()->isCheckedIn())->toBeTrue();

        // 2. Uncheck-in
        $this->actingAs($orgData['user'])
            ->from(route('organizer.registrations.checkin-list', $event))
            ->post(route('organizer.registrations.uncheckin', $registration))
            ->assertRedirect(route('organizer.registrations.checkin-list', $event))
            ->assertSessionHas('success');

        expect($registration->fresh()->isCheckedIn())->toBeFalse();
    });

    test('endpoint HTTP bulk approve memvalidasi input dan menjalankan aksi', function () {
        Notification::fake();

        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);
        $reg1 = Registration::factory()->for($event)->pending()->create();
        $reg2 = Registration::factory()->for($event)->pending()->create();

        // Bulk approve tanpa pilihan ID
        $this->actingAs($orgData['user'])
            ->post(route('organizer.verification.bulk-approve', $event), ['registration_ids' => []])
            ->assertRedirect(route('organizer.verification.index', $event))
            ->assertSessionHas('error');

        // Bulk approve dengan ID valid
        $this->actingAs($orgData['user'])
            ->post(route('organizer.verification.bulk-approve', $event), ['registration_ids' => [$reg1->id, $reg2->id]])
            ->assertRedirect(route('organizer.verification.index', $event))
            ->assertSessionHas('success');

        expect($reg1->fresh()->status)->toBe(RegistrationStatus::Confirmed)
            ->and($reg2->fresh()->status)->toBe(RegistrationStatus::Confirmed);
    });

    test('komponen Livewire CheckInList merender data dan mendukung interaksi live', function () {
        $orgData = createCheckInTestOrg();
        $event = Event::factory()->published()->create(['organization_id' => $orgData['organization']->id]);

        $user1 = User::factory()->umb()->create(['name' => 'Budi Santoso', 'nim' => '41522010001']);
        $user2 = User::factory()->umb()->create(['name' => 'Dewi Lestari', 'nim' => '41822010002']);

        $reg1 = Registration::factory()->for($event)->for($user1)->confirmed()->create(['ticket_code' => 'TK-BUDI01']);
        $reg2 = Registration::factory()->for($event)->for($user2)->checkedIn()->create([
            'ticket_code' => 'TK-DEWI02',
            'checked_in_by' => $orgData['user']->id,
        ]);

        Livewire::actingAs($orgData['user'])
            ->test(CheckInList::class, ['event' => $event])
            ->assertSee('Budi Santoso')
            ->assertSee('Dewi Lestari')
            ->assertSee('TK-BUDI01')
            ->assertSee('TK-DEWI02')
            ->assertSeeHtml('50%') // 1 dari 2 terkonfirmasi sudah check-in = 50%
            // Test Search filter
            ->set('search', 'Budi')
            ->assertSee('Budi Santoso')
            ->assertDontSee('Dewi Lestari')
            // Test Status Filter: checked_in
            ->set('search', '')
            ->set('filter', 'checked_in')
            ->assertSee('Dewi Lestari')
            ->assertDontSee('Budi Santoso')
            // Test Check-in action via Livewire
            ->set('filter', 'all')
            ->call('checkIn', $reg1->id)
            ->assertSee('telah check-in pada pukul');

        expect($reg1->fresh()->isCheckedIn())->toBeTrue();

        // Test Cancel Check-in action via Livewire
        Livewire::actingAs($orgData['user'])
            ->test(CheckInList::class, ['event' => $event])
            ->call('cancelCheckIn', $reg1->id)
            ->assertSee('berhasil dibatalkan');

        expect($reg1->fresh()->isCheckedIn())->toBeFalse();
    });
});
