<?php

use App\Actions\Registration\CancelRegistration;
use App\Enums\EventFormat;
use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\User;
use App\Notifications\RegistrationCancelledNotification;
use App\Services\UniqueCodeGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->otherUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567891',
    ]);

    $this->org = Organization::factory()->create([
        'name' => 'BEM Mercu Buana',
        'contact_email' => 'panitia@org.mercubuana.ac.id',
    ]);

    $this->event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'title' => 'Seminar Teknologi Cloud',
        'format' => EventFormat::Offline,
        'location_name' => 'Auditorium Tower UMB',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(4),
        'quota' => 50,
        'is_paid' => false,
    ]);
});

test('tamu (guest) yang mencoba membatalkan tiket diarahkan ke halaman login', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertRedirect(route('login'));
});

test('pengguna lain tidak dapat membatalkan tiket dan mendapat 404 (E-37, F-22)', function () {
    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->otherUser)
        ->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertNotFound();

    $this->assertEquals(RegistrationStatus::PendingVerification, $registration->fresh()->status);
});

test('kode tiket fiktif mengembalikan 404', function () {
    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', 'TK-NONEXISTENT'));

    $response->assertNotFound();
});

test('peserta dapat membatalkan pendaftaran pending_verification dan kuota terlepas (BR-12, F-22)', function () {
    Notification::fake();

    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'unique_code' => 123,
    ]);

    // Kuota terhitung aktif sebelum pembatalan
    expect(Registration::query()->where('event_id', $this->event->id)->active()->count())->toBe(1);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code), [
            'reason' => 'Ada keperluan mendadak',
        ]);

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));
    $response->assertSessionHas('success', __('ticket.cancel_success'));

    $registration->refresh();

    expect($registration->status)->toBe(RegistrationStatus::Cancelled);
    expect($registration->cancelled_at)->not->toBeNull();
    expect($registration->unique_code)->toBeNull();

    // Kuota tiket terlepas setelah dibatalkan
    expect(Registration::query()->where('event_id', $this->event->id)->active()->count())->toBe(0);

    // Riwayat log tercatat
    $log = RegistrationStatusLog::query()
        ->where('registration_id', $registration->id)
        ->latest('id')
        ->first();

    expect($log)->not->toBeNull();
    expect($log->from_status)->toBe(RegistrationStatus::PendingVerification->value);
    expect($log->to_status)->toBe(RegistrationStatus::Cancelled->value);
    expect($log->actor_id)->toBe($this->user->id);
    expect($log->note)->toContain('Ada keperluan mendadak');
    expect($log->note)->toContain('Kode unik 123 dilepaskan');

    // Notifikasi terkirim ke user
    Notification::assertSentTo(
        $this->user,
        RegistrationCancelledNotification::class,
        function (RegistrationCancelledNotification $notification) use ($registration) {
            return $notification->registration->id === $registration->id
                && $notification->event->id === $this->event->id;
        }
    );
});

test('peserta dapat membatalkan pendaftaran needs_revision dan bukti bayar tetap disimpan untuk sengketa (BR-12, F-22)', function () {
    Notification::fake();

    $registration = Registration::factory()->needsRevision()->withProof('proofs/2026/11/sample-proof.jpg')->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Cancelled);
    // Bukti bayar tetap ada (retensi/sengketa)
    expect($registration->payment_proof_path)->toBe('proofs/2026/11/sample-proof.jpg');

    Notification::assertSentTo($this->user, RegistrationCancelledNotification::class);
});

test('peserta dapat membatalkan pendaftaran confirmed sebelum acara dimulai (BR-12, F-22)', function () {
    Notification::fake();

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertRedirect(route('tickets.show', $registration->ticket_code));

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Cancelled);

    Notification::assertSentTo($this->user, RegistrationCancelledNotification::class);
});

test('peserta TIDAK dapat membatalkan tiket jika acara sudah dimulai (BR-12)', function () {
    Notification::fake();

    $this->event->update([
        'start_at' => now()->subHours(1),
        'end_at' => now()->addHours(2),
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    // Ditolak oleh Policy (403 Forbidden)
    $response->assertForbidden();

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Confirmed);
    expect($registration->cancelled_at)->toBeNull();

    Notification::assertNothingSent();
});

test('peserta TIDAK dapat membatalkan tiket berstatus rejected (BR-12)', function () {
    Notification::fake();

    $registration = Registration::factory()->rejected()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertForbidden();

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Rejected);

    Notification::assertNothingSent();
});

test('peserta TIDAK dapat membatalkan tiket yang sudah dibatalkan sebelumnya (BR-12)', function () {
    Notification::fake();

    $registration = Registration::factory()->cancelled()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $response = $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    $response->assertForbidden();

    $registration->refresh();
    expect($registration->status)->toBe(RegistrationStatus::Cancelled);

    Notification::assertNothingSent();
});

test('pembatalan melepaskan reservasi kode unik dari cache UniqueCodeGenerator (BR-12, F-19, F-22)', function () {
    Notification::fake();

    $paidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);

    $generator = app(UniqueCodeGenerator::class);
    $reservedCode = $generator->reserve($paidEvent, $this->user);

    $registration = Registration::factory()->pending()->create([
        'event_id' => $paidEvent->id,
        'user_id' => $this->user->id,
        'unique_code' => $reservedCode,
    ]);

    expect(Cache::get("paycode:{$paidEvent->id}:{$reservedCode}"))->toBe($this->user->id);

    $this->actingAs($this->user)
        ->post(route('tickets.cancel', $registration->ticket_code));

    expect(Cache::get("paycode:{$paidEvent->id}:{$reservedCode}"))->toBeNull();
    expect(Cache::get("paycode:user:{$paidEvent->id}:{$this->user->id}"))->toBeNull();
});

test('tampilan halaman tiket memuat modal dan tombol pembatalan bila tiket dapat dibatalkan (F-22)', function () {
    $this->withoutVite();

    $registration = Registration::factory()->pending()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee(__('ticket.detail.cancel_registration'))
        ->assertSee(__('ticket.detail.cancel_modal_title'))
        ->assertSee(__('ticket.detail.cancel_modal_submit'))
        ->assertSee(route('tickets.cancel', $registration->ticket_code));
});

test('modal pembatalan menampilkan peringatan khusus untuk acara berbayar (F-22)', function () {
    $this->withoutVite();

    $paidEvent = Event::factory()->published()->paid(75000)->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
    ]);

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $paidEvent->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.show', $registration->ticket_code))
        ->assertOk()
        ->assertSee(__('ticket.detail.cancel_modal_paid_notice'));
});

test('tampilan halaman tiket TIDAK memuat tombol pembatalan jika tiket berstatus ditolak atau dibatalkan (F-22)', function () {
    $this->withoutVite();

    $rejectedRegistration = Registration::factory()->rejected()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->get(route('tickets.show', $rejectedRegistration->ticket_code))
        ->assertOk()
        ->assertDontSee(__('ticket.detail.cancel_modal_title'))
        ->assertDontSee(route('tickets.cancel', $rejectedRegistration->ticket_code));
});

test('action CancelRegistration melempar exception bila status tidak valid atau acara sudah mulai', function () {
    $action = app(CancelRegistration::class);

    // 1. Status rejected
    $rejected = Registration::factory()->rejected()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);

    expect(fn () => $action->handle($rejected, $this->user))
        ->toThrow(RegistrationException::class, 'Pendaftaran dengan status ini tidak bisa dibatalkan.');

    // 2. Acara sudah mulai
    $pastEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->subDay(),
        'end_at' => now()->addDay(),
    ]);

    $pendingPast = Registration::factory()->pending()->create([
        'event_id' => $pastEvent->id,
        'user_id' => $this->user->id,
    ]);

    expect(fn () => $action->handle($pendingPast, $this->user))
        ->toThrow(RegistrationException::class, 'Pendaftaran tidak bisa dibatalkan karena acara sudah dimulai.');
});
