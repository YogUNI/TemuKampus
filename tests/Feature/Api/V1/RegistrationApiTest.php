<?php

use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Kontrak pendaftaran acara + pembayaran manual untuk aplikasi mobile.
 *
 * Aturannya dieksekusi action yang sama dengan website (RegistrationGate,
 * UniqueCodeGenerator, RegisterToEvent, ResubmitProof, CancelRegistration),
 * jadi tes ini juga mengunci paritas web ↔ aplikasi.
 */
function apiRegistrationUser(array $attributes = []): User
{
    return User::factory()->umb()->create(array_merge([
        'email_verified_at' => now(),
    ], $attributes));
}

function apiRegistrationEvent(array $attributes = []): Event
{
    $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    return Event::factory()->published()->create(array_merge([
        'organization_id' => $org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'quota' => 50,
    ], $attributes));
}

function apiAs(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

beforeEach(function () {
    Storage::fake('public');
});

describe('GET /api/v1/events/{slug}/payment-preview', function () {

    it('memberi nominal transfer + kode unik 3 digit untuk acara berbayar', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => true, 'price' => 25000, 'use_unique_code' => true]);

        $response = $this->withHeaders(apiAs($user))
            ->getJson('/api/v1/events/'.$event->slug.'/payment-preview')
            ->assertOk();

        $data = $response->json('data');

        expect($data['ticket_price'])->toBe(25000)
            ->and($data['unique_code'])->toBeGreaterThanOrEqual(1)
            ->and($data['unique_code'])->toBeLessThanOrEqual(999)
            ->and($data['total_amount_due'])->toBe(25000 + $data['unique_code'])
            ->and($data['formatted_total'])->toStartWith('Rp ')
            ->and($data['can_register'])->toBeTrue();
    });

    it('acara gratis tidak meminta kode unik', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => false, 'price' => 0]);

        $this->withHeaders(apiAs($user))
            ->getJson('/api/v1/events/'.$event->slug.'/payment-preview')
            ->assertOk()
            ->assertJsonPath('data.unique_code', 0)
            ->assertJsonPath('data.total_amount_due', 0)
            ->assertJsonPath('data.can_register', true);
    });

    it('menolak permintaan tanpa token', function () {
        $event = apiRegistrationEvent();

        $this->getJson('/api/v1/events/'.$event->slug.'/payment-preview')
            ->assertUnauthorized();
    });
});

describe('POST /api/v1/events/{slug}/register', function () {

    it('mendaftar acara gratis dan langsung terkonfirmasi', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => false, 'price' => 0]);

        $response = $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$event->slug.'/register', [
                'terms_accepted' => 1,
            ])
            ->assertCreated();

        $response->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.status_label', 'Terkonfirmasi');

        expect($response->json('data.ticket_code'))->toStartWith('TK-');
        expect($event->registrations()->where('user_id', $user->id)->count())->toBe(1);
    });

    it('mewajibkan bukti transfer untuk acara berbayar', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => true, 'price' => 25000, 'use_unique_code' => true]);

        $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$event->slug.'/register', [
                'terms_accepted' => 1,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['payment_proof']);
    });

    it('mendaftar acara berbayar dengan bukti transfer menjadi menunggu verifikasi', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => true, 'price' => 25000, 'use_unique_code' => true]);

        $preview = $this->withHeaders(apiAs($user))
            ->getJson('/api/v1/events/'.$event->slug.'/payment-preview')
            ->assertOk();

        $expectedCode = $preview->json('data.unique_code');

        $response = $this->withHeaders(apiAs($user))
            ->post('/api/v1/events/'.$event->slug.'/register', [
                'terms_accepted' => '1',
                'payment_proof' => UploadedFile::fake()->image('bukti.jpg', 900, 1200),
            ], ['Accept' => 'application/json'])
            ->assertCreated();

        $response->assertJsonPath('data.status', 'pending_verification');

        $registration = Registration::query()->where('user_id', $user->id)->firstOrFail();

        // Kode unik yang tampil di pratinjau HARUS sama dengan yang dicatat,
        // supaya nominal yang ditransfer peserta tidak meleset.
        expect($registration->unique_code)->toBe($expectedCode)
            ->and($registration->amount_due)->toBe(25000 + $expectedCode)
            ->and($registration->payment_proof_path)->not->toBeNull();
    });

    it('idempoten: mendaftar dua kali mengembalikan tiket yang sama', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => false, 'price' => 0]);

        $first = $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$event->slug.'/register', ['terms_accepted' => 1])
            ->assertCreated();

        $second = $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$event->slug.'/register', ['terms_accepted' => 1])
            ->assertOk();

        expect($second->json('data.ticket_code'))->toBe($first->json('data.ticket_code'));
        expect($event->registrations()->where('user_id', $user->id)->count())->toBe(1);
    });

    it('menolak peserta eksternal pada acara khusus UMB', function () {
        $external = User::factory()->create([
            'account_type' => 'external',
            'email_verified_at' => now(),
            'phone' => '081234567890',
            'institution_name' => 'Universitas Indonesia',
        ]);
        $event = apiRegistrationEvent(['audience' => 'umb_only']);

        $this->withHeaders(apiAs($external))
            ->postJson('/api/v1/events/'.$event->slug.'/register', ['terms_accepted' => 1])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    });

    it('menolak pendaftaran saat kuota penuh', function () {
        $event = apiRegistrationEvent(['quota' => 1, 'is_paid' => false, 'price' => 0]);

        Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => apiRegistrationUser()->id,
        ]);

        $user = apiRegistrationUser();

        $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$event->slug.'/register', ['terms_accepted' => 1])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    });
});

describe('POST /api/v1/tickets/{code}/resubmit-proof', function () {

    it('mengganti bukti transfer saat status perlu revisi', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => true, 'price' => 25000, 'use_unique_code' => true]);

        $registration = Registration::factory()->needsRevision()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'payment_proof_path' => 'proofs/2026/11/lama.jpg',
        ]);

        $this->withHeaders(apiAs($user))
            ->post('/api/v1/tickets/'.$registration->ticket_code.'/resubmit-proof', [
                'payment_proof' => UploadedFile::fake()->image('baru.jpg', 900, 1200),
            ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('success', true);

        expect($registration->fresh()->payment_proof_path)->not->toBe('proofs/2026/11/lama.jpg');
    });

    it('404 saat tiket milik orang lain', function () {
        $owner = apiRegistrationUser();
        $other = apiRegistrationUser();
        $event = apiRegistrationEvent(['is_paid' => true, 'price' => 25000, 'use_unique_code' => true]);

        $registration = Registration::factory()->needsRevision()->create([
            'event_id' => $event->id,
            'user_id' => $owner->id,
        ]);

        $this->withHeaders(apiAs($other))
            ->post('/api/v1/tickets/'.$registration->ticket_code.'/resubmit-proof', [
                'payment_proof' => UploadedFile::fake()->image('x.jpg', 900, 1200),
            ], ['Accept' => 'application/json'])
            ->assertNotFound();
    });
});

describe('DELETE /api/v1/tickets/{code}', function () {

    it('membatalkan pendaftaran milik sendiri', function () {
        $user = apiRegistrationUser();
        $event = apiRegistrationEvent();

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $user->id,
        ]);

        $this->withHeaders(apiAs($user))
            ->deleteJson('/api/v1/tickets/'.$registration->ticket_code)
            ->assertOk()
            ->assertJsonPath('success', true);

        expect($registration->fresh()->status)->toBe(RegistrationStatus::Cancelled);
    });

    it('404 saat membatalkan tiket milik orang lain', function () {
        $owner = apiRegistrationUser();
        $other = apiRegistrationUser();
        $event = apiRegistrationEvent();

        $registration = Registration::factory()->confirmed()->create([
            'event_id' => $event->id,
            'user_id' => $owner->id,
        ]);

        $this->withHeaders(apiAs($other))
            ->deleteJson('/api/v1/tickets/'.$registration->ticket_code)
            ->assertNotFound();
    });
    it('404 untuk acara draf atau tersembunyi', function () {
        $user = apiRegistrationUser();
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        // status & hidden_at adalah kolom "protected" di factory, jadi wajib
        // memakai state draft()/hidden() — bukan atribut create().
        $draft = Event::factory()->draft()->create([
            'organization_id' => $org->id,
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
        ]);

        $hidden = Event::factory()->hidden()->create([
            'organization_id' => $org->id,
            'start_at' => now()->addDays(5),
            'end_at' => now()->addDays(5)->addHours(3),
        ]);

        $this->withHeaders(apiAs($user))
            ->postJson('/api/v1/events/'.$draft->slug.'/register', ['terms_accepted' => 1])
            ->assertNotFound();

        $this->withHeaders(apiAs($user))
            ->getJson('/api/v1/events/'.$hidden->slug.'/payment-preview')
            ->assertNotFound();
    });
});
