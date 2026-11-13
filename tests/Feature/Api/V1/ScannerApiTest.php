<?php

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Kontrak scanner pintu & presensi panitia untuk aplikasi mobile.
 *
 * Check-in memakai action `CheckInParticipant` yang sama dengan panel web,
 * jadi larangan dobel check-in dan syarat status confirmed berlaku identik.
 */
function scannerPanitia(Organization $organization): User
{
    $user = User::factory()->umb()->admin()->create(['email_verified_at' => now()]);

    OrganizationMember::create([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    return $user;
}

function scannerOrg(): Organization
{
    return Organization::factory()->create(['status' => OrganizationStatus::Active]);
}

function scannerEvent(Organization $organization, array $attributes = []): Event
{
    return Event::factory()->published()->create(array_merge([
        'organization_id' => $organization->id,
        'start_at' => now()->addHours(2),
        'end_at' => now()->addHours(6),
        'quota' => 100,
    ], $attributes));
}

function scannerHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

beforeEach(function () {
    Storage::fake('public');
});

describe('GET /api/v1/panitia/events', function () {

    it('hanya menampilkan acara organisasi yang dikelola pengguna', function () {
        $org = scannerOrg();
        $otherOrg = scannerOrg();
        $panitia = scannerPanitia($org);

        scannerEvent($org, ['title' => 'Acara Saya']);
        scannerEvent($otherOrg, ['title' => 'Acara Orang Lain']);

        $response = $this->withHeaders(scannerHeaders($panitia))
            ->getJson('/api/v1/panitia/events')
            ->assertOk();

        expect($response->json('data'))->toHaveCount(1);
        expect($response->json('data.0.title'))->toBe('Acara Saya');
        expect($response->json('data.0'))->toHaveKeys([
            'id', 'title', 'slug', 'total_quota', 'registered_count', 'attended_count', 'organization_name',
        ]);
    });
});

describe('POST /api/v1/panitia/check-in/scan', function () {

    it('berhasil check-in tiket terkonfirmasi', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $peserta = User::factory()->umb()->create();
        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $peserta->id,
        ]);

        $response = $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => $registration->ticket_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'SUCCESS');

        expect($response->json('data.participant.name'))->toBe($peserta->name);
        expect($registration->fresh()->checked_in_at)->not->toBeNull();
    });

    it('menolak dobel check-in', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => $registration->ticket_code,
            ])->assertOk();

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => $registration->ticket_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'ALREADY_CHECKED_IN');
    });

    it('menolak tiket yang belum terkonfirmasi', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $registration = Registration::factory()->pending()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => $registration->ticket_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'INVALID_TICKET');
    });

    it('kode asing menghasilkan INVALID_TICKET', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => 'TK-NGAWUR',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'INVALID_TICKET');
    });

    it('menolak pengguna yang bukan panitia acara', function () {
        $org = scannerOrg();
        $event = scannerEvent($org);
        $outsider = User::factory()->umb()->create();

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);

        $this->withHeaders(scannerHeaders($outsider))
            ->postJson('/api/v1/panitia/check-in/scan', [
                'event_id' => $event->id,
                'ticket_code' => $registration->ticket_code,
            ])
            ->assertForbidden();
    });

    it('bekerja juga lewat alias /organizer/events/{id}/scan', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/organizer/events/'.$event->id.'/scan', [
                'ticket_code' => $registration->ticket_code,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'SUCCESS');
    });
});

describe('POST /api/v1/panitia/check-in/manual', function () {

    it('menemukan peserta lewat NIM', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $peserta = User::factory()->umb()->create(['nim' => '41524010001']);
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $peserta->id,
        ]);

        $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/manual', [
                'event_id' => $event->id,
                'query' => '41524010001',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'SUCCESS')
            ->assertJsonPath('data.participant.nim', '41524010001');
    });

    it('memberi pesan jelas bila peserta tidak ditemukan', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org);

        $response = $this->withHeaders(scannerHeaders($panitia))
            ->postJson('/api/v1/panitia/check-in/manual', [
                'event_id' => $event->id,
                'query' => 'Tidak Ada Nama Ini',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'INVALID_TICKET');

        expect($response->json('message'))->toContain('tidak ditemukan');
    });
});

describe('GET /api/v1/organizer/events/{event}/attendance', function () {

    it('meringkas kehadiran acara', function () {
        $org = scannerOrg();
        $panitia = scannerPanitia($org);
        $event = scannerEvent($org, ['quota' => 10]);

        Registration::factory()->confirmed()->checkedIn()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);
        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => User::factory()->umb()->create()->id,
        ]);

        $this->withHeaders(scannerHeaders($panitia))
            ->getJson('/api/v1/organizer/events/'.$event->id.'/attendance')
            ->assertOk()
            ->assertJsonPath('data.registered_count', 2)
            ->assertJsonPath('data.attended_count', 1)
            ->assertJsonPath('data.not_attended_count', 1)
            ->assertJsonPath('data.total_quota', 10);
    });

    it('menolak pengguna yang bukan panitia', function () {
        $org = scannerOrg();
        $event = scannerEvent($org);
        $outsider = User::factory()->umb()->create();

        $this->withHeaders(scannerHeaders($outsider))
            ->getJson('/api/v1/organizer/events/'.$event->id.'/attendance')
            ->assertForbidden();
    });
});
