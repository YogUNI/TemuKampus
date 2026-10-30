<?php

use App\Actions\Registration\RegisterToEvent;
use App\Enums\RegistrationStatus;
use App\Enums\UserStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Support\TicketCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('proofs');
    $this->action = app(RegisterToEvent::class);

    $this->org = Organization::factory()->create();

    // Event publik, gratis, aktif dan siap didaftar
    $this->event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
        'price' => 0,
        'quota' => 100,
    ]);

    // User mahasiswa UMB lengkap & aktif
    $this->user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);
});

test('RegisterToEvent requires user consent and throws consentRequired exception', function () {
    expect(fn () => $this->action->handle($this->user, $this->event, consent: false))
        ->toThrow(RegistrationException::class, 'Centang persetujuan');
});

test('RegisterToEvent rejects user with unverified email', function () {
    $unverifiedUser = User::factory()->umb()->unverified()->create([
        'phone' => '081234567890',
    ]);

    expect(fn () => $this->action->handle($unverifiedUser, $this->event))
        ->toThrow(RegistrationException::class, 'Verifikasi emailmu dulu');
});

test('RegisterToEvent rejects user with incomplete profile (missing phone)', function () {
    $incompleteUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => null,
    ]);

    expect(fn () => $this->action->handle($incompleteUser, $this->event))
        ->toThrow(RegistrationException::class, 'Lengkapi profilmu dulu');
});

test('RegisterToEvent rejects suspended user', function () {
    $suspendedUser = User::factory()->umb()->suspended()->create([
        'phone' => '081234567890',
    ]);

    expect(fn () => $this->action->handle($suspendedUser, $this->event))
        ->toThrow(RegistrationException::class, 'Akunmu ditangguhkan');
});

test('RegisterToEvent rejects draft event', function () {
    $draftEvent = Event::factory()->draft()->create([
        'organization_id' => $this->org->id,
    ]);

    expect(fn () => $this->action->handle($this->user, $draftEvent))
        ->toThrow(RegistrationException::class, 'Event ini belum dibuka.');
});

test('RegisterToEvent rejects cancelled event', function () {
    $cancelledEvent = Event::factory()->cancelled()->create([
        'organization_id' => $this->org->id,
    ]);

    expect(fn () => $this->action->handle($this->user, $cancelledEvent))
        ->toThrow(RegistrationException::class, 'Event ini dibatalkan oleh penyelenggara.');
});

test('RegisterToEvent rejects hidden event', function () {
    $hiddenEvent = Event::factory()->hidden()->create([
        'organization_id' => $this->org->id,
    ]);

    expect(fn () => $this->action->handle($this->user, $hiddenEvent))
        ->toThrow(RegistrationException::class, 'Event ini sedang tidak tersedia.');
});

test('RegisterToEvent rejects event that has already ended', function () {
    $endedEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->subDays(2),
        'end_at' => now()->subDay(),
    ]);

    expect(fn () => $this->action->handle($this->user, $endedEvent))
        ->toThrow(RegistrationException::class, 'Acara ini sudah selesai.');
});

test('RegisterToEvent rejects event when registration window has not opened yet', function () {
    $notOpenEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(10),
        'end_at' => now()->addDays(10)->addHours(2),
        'registration_open_at' => now()->addDays(2),
        'registration_close_at' => now()->addDays(8),
    ]);

    expect(fn () => $this->action->handle($this->user, $notOpenEvent))
        ->toThrow(RegistrationException::class, 'Pendaftaran dibuka pada');
});

test('RegisterToEvent rejects event when registration window has closed', function () {
    $closedEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
        'registration_open_at' => now()->subDays(5),
        'registration_close_at' => now()->subDay(),
    ]);

    expect(fn () => $this->action->handle($this->user, $closedEvent))
        ->toThrow(RegistrationException::class, 'Pendaftaran sudah ditutup.');
});

test('RegisterToEvent successfully registers user when all guards pass for free event', function () {
    $registration = $this->action->handle($this->user, $this->event);

    expect($registration)->toBeInstanceOf(Registration::class)
        ->and($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->amount_due)->toBe(0)
        ->and($registration->unique_code)->toBeNull()
        ->and($registration->user_id)->toBe($this->user->id)
        ->and($registration->event_id)->toBe($this->event->id)
        ->and(TicketCode::isValid($registration->ticket_code))->toBeTrue()
        ->and($registration->consent_at)->not->toBeNull();

    // Verifikasi log transisi tercatat
    expect($registration->statusLogs)->toHaveCount(1)
        ->and($registration->statusLogs->first()->from_status)->toBeNull()
        ->and($registration->statusLogs->first()->to_status)->toBe(RegistrationStatus::Confirmed->value)
        ->and($registration->statusLogs->first()->actor_id)->toBe($this->user->id);
});

test('RegisterToEvent cleans up stored proof file if transaction throws exception', function () {
    $paidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(3),
        'registration_open_at' => now()->subDay(),
        'registration_close_at' => now()->addDays(4),
    ]);

    // Buat mock proof
    $proof = UploadedFile::fake()->image('bukti.jpg', 500, 500)->size(500);

    // Tangguhkan akun user agar melempar exception di dalam transaksi DB
    $this->user->forceFill(['status' => UserStatus::Suspended->value])->save();

    try {
        $this->action->handle($this->user, $paidEvent, proof: $proof);
        test()->fail('Should have thrown RegistrationException');
    } catch (RegistrationException $e) {
        // Verifikasi bahwa berkas bukti bayar langsung dihapus dari disk privat
        expect(Storage::disk('proofs')->allFiles())->toBeEmpty();
    }
});
