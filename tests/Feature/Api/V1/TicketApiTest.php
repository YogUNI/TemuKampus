<?php

use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

/**
 * Kontrak tiket peserta untuk aplikasi mobile.
 *
 * Tab memakai `TicketFeed` (sumber yang sama dengan halaman /tiket web), dan
 * BR-13 dikunci di sini: link grup WhatsApp hanya terbuka untuk tiket confirmed.
 */
function ticketUser(): User
{
    return User::factory()->umb()->create(['email_verified_at' => now()]);
}

function ticketEvent(array $attributes = []): Event
{
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    return Event::factory()->published()->create(array_merge([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'wa_group_link' => 'https://chat.whatsapp.com/abc123',
        'online_url' => 'https://zoom.us/j/12345',
    ], $attributes));
}

function ticketHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

beforeEach(function () {
    Storage::fake('public');
});

describe('GET /api/v1/tickets', function () {

    it('hanya mengembalikan tiket milik pengguna', function () {
        $me = ticketUser();
        $other = ticketUser();
        $event = ticketEvent();

        Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $me->id]);
        Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $other->id]);

        $response = $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets?tab=upcoming')
            ->assertOk();

        expect($response->json('data'))->toHaveCount(1);
        expect($response->json('data.0.participant.name'))->toBe($me->name);
    });

    it('memetakan tab aplikasi ke tab web', function () {
        $me = ticketUser();
        $upcoming = ticketEvent();
        $finished = ticketEvent(['start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)->addHours(3)]);

        Registration::factory()->confirmed()->create(['event_id' => $upcoming->id, 'user_id' => $me->id]);
        Registration::factory()->confirmed()->create(['event_id' => $finished->id, 'user_id' => $me->id]);
        Registration::factory()->pending()->create(['event_id' => $upcoming->id, 'user_id' => ticketUser()->id]);
        Registration::factory()->needsRevision()->create([
            'event_id' => ticketEvent()->id,
            'user_id' => $me->id,
        ]);
        Registration::factory()->cancelled()->create([
            'event_id' => ticketEvent()->id,
            'user_id' => $me->id,
        ]);

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets?tab=upcoming')
            ->assertOk()
            ->assertJsonPath('tab', 'akan-datang')
            ->assertJsonCount(1, 'data');

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets?tab=pending')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets?tab=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets?tab=cancelled')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    });

    it('mengirim jumlah tiket per tab untuk badge', function () {
        $me = ticketUser();
        $event = ticketEvent();

        Registration::factory()->confirmed()->create(['event_id' => $event->id, 'user_id' => $me->id]);

        $response = $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets')
            ->assertOk();

        expect($response->json('counts.akan-datang'))->toBe(1)
            ->and($response->json('counts.menunggu'))->toBe(0)
            ->and($response->json('counts.selesai'))->toBe(0)
            ->and($response->json('counts.dibatalkan'))->toBe(0);
    });

    it('menolak permintaan tanpa token', function () {
        $this->getJson('/api/v1/tickets')->assertUnauthorized();
    });
});

describe('GET /api/v1/tickets/{code}', function () {

    it('membuka link grup WhatsApp hanya untuk tiket terkonfirmasi (BR-13)', function () {
        $me = ticketUser();
        $event = ticketEvent();

        $confirmed = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $me->id,
        ]);
        $pending = Registration::factory()->pending()->create([
            'event_id' => ticketEvent()->id,
            'user_id' => $me->id,
        ]);

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets/'.$confirmed->ticket_code)
            ->assertOk()
            ->assertJsonPath('data.unlocked_access.can_access_links', true)
            ->assertJsonPath('data.unlocked_access.wa_group_url', 'https://chat.whatsapp.com/abc123');

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets/'.$pending->ticket_code)
            ->assertOk()
            ->assertJsonPath('data.unlocked_access.can_access_links', false)
            ->assertJsonPath('data.unlocked_access.wa_group_url', null)
            ->assertJsonPath('data.unlocked_access.meeting_url', null);
    });

    it('mengirim data peserta & acara sesuai kontrak TicketModel', function () {
        $me = ticketUser();
        $event = ticketEvent();
        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $me->id,
        ]);

        $this->withHeaders(ticketHeaders($me))
            ->getJson('/api/v1/tickets/'.$registration->ticket_code)
            ->assertOk()
            ->assertJsonPath('data.ticket_code', $registration->ticket_code)
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.status_label', 'Terkonfirmasi')
            ->assertJsonPath('data.participant.nim', $me->nim)
            ->assertJsonPath('data.event.title', $event->title)
            ->assertJsonStructure([
                'data' => [
                    'participant' => ['name', 'nim', 'study_program', 'cohort_year'],
                    'event' => ['title', 'slug', 'poster_url', 'start_at', 'location', 'format'],
                    'unlocked_access' => ['can_access_links', 'wa_group_url', 'meeting_url'],
                    'amount_paid', 'revision_notes', 'checked_in_at', 'registered_at',
                ],
            ]);
    });

    it('404 untuk tiket milik orang lain', function () {
        $owner = ticketUser();
        $other = ticketUser();
        $registration = Registration::factory()->confirmed()->create([
            'event_id' => ticketEvent()->id,
            'user_id' => $owner->id,
        ]);

        $this->withHeaders(ticketHeaders($other))
            ->getJson('/api/v1/tickets/'.$registration->ticket_code)
            ->assertNotFound();
    });
});

describe('GET /api/v1/tickets/{code}/proof', function () {

    it('menolak bukti milik peserta lain', function () {
        $owner = ticketUser();
        $other = ticketUser();
        $registration = Registration::factory()->needsRevision()->withProof('proofs/2026/11/bukti.jpg')->create([
            'event_id' => ticketEvent()->id,
            'user_id' => $owner->id,
        ]);

        $this->withHeaders(ticketHeaders($other))
            ->getJson('/api/v1/tickets/'.$registration->ticket_code.'/proof')
            ->assertNotFound();
    });
});
