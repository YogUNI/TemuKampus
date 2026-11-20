<?php

use App\Enums\OrganizationRole;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

/**
 * Panel panitia di aplikasi: ringkasan, verifikasi pembayaran, daftar peserta,
 * presensi, dan publikasi acara.
 *
 * Semua aksi memakai action + gate yang sama dengan panel web, jadi tes ini
 * memastikan aplikasi tidak punya aturan sendiri (mis. bisa menyetujui
 * pendaftaran acara organisasi lain).
 */
function panitiaUser(Organization $organization): User
{
    $user = User::factory()->umb()->admin()->create(['email_verified_at' => now()]);

    OrganizationMember::create([
        'organization_id' => $organization->id,
        'user_id' => $user->id,
        'role' => OrganizationRole::Owner,
    ]);

    return $user;
}

function panitiaEvent(Organization $organization, array $attributes = []): Event
{
    return Event::factory()->published()->create(array_merge([
        'organization_id' => $organization->id,
        'is_paid' => true,
        'price' => 50000,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(3),
        'quota' => 100,
    ], $attributes));
}

function peserta(): User
{
    return User::factory()->umb()->create(['email_verified_at' => now()]);
}

beforeEach(function () {
    $this->org = Organization::factory()->create();
    $this->panitia = panitiaUser($this->org);
    $this->event = panitiaEvent($this->org);
});

it('menolak pengguna biasa membuka panel panitia', function () {
    Sanctum::actingAs(peserta());

    $this->getJson('/api/v1/panitia/dashboard')->assertForbidden();
});

it('dashboard hanya menghitung acara yang dikelola', function () {
    Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    // Acara organisasi lain tidak boleh ikut terhitung.
    $lain = panitiaEvent(Organization::factory()->create());
    Registration::factory()->confirmed()->create([
        'event_id' => $lain->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->getJson('/api/v1/panitia/dashboard')
        ->assertOk()
        ->assertJsonPath('data.events_total', 1)
        ->assertJsonPath('data.pending_verification', 1)
        ->assertJsonPath('data.confirmed', 1);
});

it('menampilkan daftar peserta dengan filter tab dan pencarian', function () {
    $menunggu = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $response = $this->getJson("/api/v1/panitia/events/{$this->event->id}/registrations?tab=menunggu");

    $response->assertOk()
        ->assertJsonPath('meta.counts.menunggu', 1)
        ->assertJsonPath('meta.counts.terkonfirmasi', 1);

    expect(collect($response->json('data'))->pluck('ticket_code')->all())
        ->toBe([$menunggu->ticket_code]);
});

it('panitia organisasi lain tidak bisa melihat peserta acara ini', function () {
    $lain = panitiaUser(Organization::factory()->create());

    Sanctum::actingAs($lain);

    $this->getJson("/api/v1/panitia/events/{$this->event->id}/registrations")
        ->assertForbidden();
});

it('menyetujui pendaftaran lewat aplikasi menerbitkan tiket', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/registrations/{$registration->id}/approve")
        ->assertOk()
        ->assertJsonPath('data.status', RegistrationStatus::Confirmed->value);

    expect($registration->fresh()->status)->toBe(RegistrationStatus::Confirmed);
});

it('meminta revisi menyimpan catatan untuk peserta', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/registrations/{$registration->id}/revise", [
        'review_note' => 'Bukti transfer buram, mohon unggah ulang.',
    ])->assertOk();

    $registration->refresh();

    expect($registration->status)->toBe(RegistrationStatus::NeedsRevision)
        ->and($registration->review_note)->toContain('buram');
});

it('menolak pendaftaran menyimpan alasan', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/registrations/{$registration->id}/reject", [
        'review_note' => 'Nominal transfer tidak sesuai tagihan.',
    ])->assertOk();

    expect($registration->fresh()->status)->toBe(RegistrationStatus::Rejected);
});

it('catatan revisi wajib diisi', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/registrations/{$registration->id}/revise", [
        'review_note' => '',
    ])->assertStatus(422);
});

it('menandai hadir dan membatalkan kehadiran dari daftar peserta', function () {
    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/registrations/{$registration->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.is_checked_in', true);

    expect($registration->fresh()->checked_in_at)->not->toBeNull();

    $this->deleteJson("/api/v1/panitia/registrations/{$registration->id}/check-in")
        ->assertOk()
        ->assertJsonPath('data.is_checked_in', false);

    expect($registration->fresh()->checked_in_at)->toBeNull();
});

it('menyetujui banyak pendaftaran sekaligus', function () {
    $ids = collect(range(1, 3))->map(fn () => Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ])->id)->all();

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/events/{$this->event->id}/registrations/bulk-approve", [
        'registration_ids' => $ids,
    ])->assertOk()->assertJsonPath('data.approved_count', 3);

    expect(Registration::query()->whereIn('id', $ids)->where('status', RegistrationStatus::Confirmed)->count())
        ->toBe(3);
});

it('bukti transfer 404 bila peserta belum mengunggah', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
        'payment_proof_path' => null,
    ]);

    Sanctum::actingAs($this->panitia);

    $this->getJson("/api/v1/panitia/registrations/{$registration->id}/proof")
        ->assertNotFound();
});

it('mempublikasikan dan mengembalikan acara ke draf', function () {
    // Publikasi menuntut kelengkapan wajib (kategori, poster, rekening) —
    // aturan yang sama dengan web, jadi draf uji harus lengkap.
    $draft = panitiaEvent($this->org, [
        'status' => \App\Enums\EventStatus::Draft,
        'category_id' => \App\Models\Category::factory()->create()->id,
        'poster_path' => 'posters/demo/konser-akustik.webp',
        'payment_bank_name' => 'BNI',
        'payment_account_number' => '0123456789',
        'payment_account_name' => 'BEM FASILKOM',
    ]);

    Sanctum::actingAs($this->panitia);

    $this->postJson("/api/v1/panitia/events/{$draft->id}/publish")->assertOk();
    expect($draft->fresh()->status)->toBe(\App\Enums\EventStatus::Published);

    $this->postJson("/api/v1/panitia/events/{$draft->id}/unpublish")->assertOk();
    expect($draft->fresh()->status)->toBe(\App\Enums\EventStatus::Draft);
});

it('panitia dapat mengunduh rekap peserta format CSV', function () {
    Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $response = $this->get("/api/v1/panitia/events/{$this->event->id}/export-csv");
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('text/csv');
});

it('panitia dapat mengunduh lembar presensi format PDF', function () {
    Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => peserta()->id,
    ]);

    Sanctum::actingAs($this->panitia);

    $response = $this->get("/api/v1/panitia/events/{$this->event->id}/attendance-sheet");
    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf');
});

