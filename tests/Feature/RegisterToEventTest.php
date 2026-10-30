<?php

use App\Actions\Registration\RegisterToEvent;
use App\Enums\Audience;
use App\Enums\RegistrationStatus;
use App\Enums\UserStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\RegistrationSubmittedNotification;
use App\Services\UniqueCodeGenerator;
use App\Support\TicketCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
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

// --- SUB-STEP 8.2b TESTS: ELIGIBILITY + DUPLIKAT / DAFTAR ULANG (BR-04, BR-07, BR-11) ---

test('RegisterToEvent rejects external user when event is umb_only (BR-04)', function () {
    $umbEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'audience' => Audience::UmbOnly->value,
    ]);

    $externalUser = User::factory()->external()->create([
        'email_verified_at' => now(),
        'phone' => '089876543210',
    ]);

    expect(fn () => $this->action->handle($externalUser, $umbEvent))
        ->toThrow(RegistrationException::class, 'khusus mahasiswa Universitas Mercu Buana');
});

test('RegisterToEvent rejects UMB user with unknown study program on restricted event (BR-04)', function () {
    $prodi = StudyProgram::factory()->create([
        'code' => '415',
        'name' => 'Teknik Informatika',
    ]);

    $restrictedEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'audience' => Audience::Restricted->value,
    ]);
    $restrictedEvent->studyPrograms()->attach($prodi->id);

    // User UMB tanpa prodi yang terdata (study_program_id null)
    $unknownUser = User::factory()->umb()->withUnknownNim()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    expect(fn () => $this->action->handle($unknownUser, $restrictedEvent))
        ->toThrow(RegistrationException::class, 'Program studimu belum dikenali sistem');
});

test('RegisterToEvent rejects user not matching restricted study program or cohort (BR-04)', function () {
    $prodiMesin = StudyProgram::factory()->create(['name' => 'Teknik Mesin', 'code' => '413']);
    $prodiSipil = StudyProgram::factory()->create(['name' => 'Teknik Sipil', 'code' => '411']);

    // Event restricted khusus Teknik Mesin angkatan 2023-2025
    $restrictedEvent = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'audience' => Audience::Restricted->value,
        'cohort_min' => 2023,
        'cohort_max' => 2025,
    ]);
    $restrictedEvent->studyPrograms()->attach($prodiMesin->id);

    // User Teknik Sipil angkatan 2024 -> ditolak karena prodi tidak cocok
    $userSipil = User::factory()->umb(2024)->create([
        'study_program_id' => $prodiSipil->id,
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    expect(fn () => $this->action->handle($userSipil, $restrictedEvent))
        ->toThrow(RegistrationException::class, 'Event ini khusus');

    // User Teknik Mesin angkatan 2021 -> ditolak karena angkatan di luar batas
    $userMesinOld = User::factory()->umb(2021)->create([
        'study_program_id' => $prodiMesin->id,
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    expect(fn () => $this->action->handle($userMesinOld, $restrictedEvent))
        ->toThrow(RegistrationException::class, 'Event ini khusus');

    // User Teknik Mesin angkatan 2024 -> berhasil daftar!
    $userMesinEligible = User::factory()->umb(2024)->create([
        'study_program_id' => $prodiMesin->id,
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $reg = $this->action->handle($userMesinEligible, $restrictedEvent);
    expect($reg)->toBeInstanceOf(Registration::class)
        ->and($reg->status)->toBe(RegistrationStatus::Confirmed);
});

test('RegisterToEvent rejects duplicate registration when status is active (BR-07)', function () {
    // 1. Sudah berstatus Confirmed
    $existingConfirmed = Registration::factory()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);
    $existingConfirmed->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    expect(fn () => $this->action->handle($this->user, $this->event))
        ->toThrow(RegistrationException::class, 'Kamu sudah terdaftar di event ini.');

    // 2. Berstatus PendingVerification
    $existingConfirmed->forceFill(['status' => RegistrationStatus::PendingVerification->value])->save();
    expect(fn () => $this->action->handle($this->user, $this->event))
        ->toThrow(RegistrationException::class, 'Kamu sudah terdaftar di event ini.');

    // 3. Berstatus NeedsRevision
    $existingConfirmed->forceFill(['status' => RegistrationStatus::NeedsRevision->value])->save();
    expect(fn () => $this->action->handle($this->user, $this->event))
        ->toThrow(RegistrationException::class, 'Kamu sudah terdaftar di event ini.');
});

test('RegisterToEvent permanently rejects re-registration when previous status is rejected (BR-11)', function () {
    $existingRejected = Registration::factory()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
    ]);
    $existingRejected->forceFill(['status' => RegistrationStatus::Rejected->value])->save();

    expect(fn () => $this->action->handle($this->user, $this->event))
        ->toThrow(RegistrationException::class, 'Pendaftaranmu ditolak panitia');
});

test('RegisterToEvent allows re-registration on same row when previous status is cancelled (BR-07, BR-11)', function () {
    $originalTicketCode = 'TK-7F3KQ9';

    // Buat registrasi sebelumnya yang sudah berstatus Cancelled
    $cancelledReg = Registration::factory()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'ticket_code' => $originalTicketCode,
    ]);
    $cancelledReg->forceFill([
        'status' => RegistrationStatus::Cancelled->value,
        'cancelled_at' => now()->subDay(),
    ])->save();

    $originalId = $cancelledReg->id;

    // Lakukan pendaftaran ulang
    $newReg = $this->action->handle($this->user, $this->event);

    // Pastikan baris database yang digunakan adalah baris yang SAMA (BR-07)
    expect($newReg->id)->toBe($originalId)
        ->and($newReg->ticket_code)->toBe($originalTicketCode) // Kode tiket tetap sama
        ->and($newReg->status)->toBe(RegistrationStatus::Confirmed)
        ->and($newReg->cancelled_at)->toBeNull() // Reset waktu pembatalan
        ->and($newReg->consent_at)->not->toBeNull();

    // Verifikasi hanya ada TEPAT SATU baris registrasi di database untuk user & event ini
    expect(Registration::where('event_id', $this->event->id)->where('user_id', $this->user->id)->count())->toBe(1);

    // Verifikasi log transisi mencatat transisi dari cancelled ke status baru
    $lastLog = $newReg->statusLogs()->latest('id')->first();
    expect($lastLog)->not->toBeNull()
        ->and($lastLog->from_status)->toBe(RegistrationStatus::Cancelled->value)
        ->and($lastLog->to_status)->toBe(RegistrationStatus::Confirmed->value)
        ->and($lastLog->note)->toContain('Pendaftaran ulang');
});

// --- SUB-STEP 8.2c TESTS: KUOTA SETELAH LOCK (BR-06) ---

test('RegisterToEvent rejects registration when event quota is full with 2 active registrations (BR-06)', function () {
    // Event kuota 2
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => 2,
    ]);

    // Pendaftar 1: Confirmed (aktif)
    $user1 = User::factory()->umb()->create();
    $reg1 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user1->id]);
    $reg1->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    // Pendaftar 2: PendingVerification (aktif)
    $user2 = User::factory()->umb()->create();
    $reg2 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user2->id]);
    $reg2->forceFill(['status' => RegistrationStatus::PendingVerification->value])->save();

    // Pendaftar 3 (user kita): mencoba mendaftar saat kuota 2 sudah penuh (2 aktif >= 2)
    expect(fn () => $this->action->handle($this->user, $event))
        ->toThrow(RegistrationException::class, 'Kuota sudah penuh. Lihat event lain yang cocok untukmu.');
});

test('RegisterToEvent allows registration when quota is 2 with 1 pending and 1 cancelled (BR-06)', function () {
    // Event kuota 2
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => 2,
    ]);

    // Pendaftar 1: PendingVerification (aktif)
    $user1 = User::factory()->umb()->create();
    $reg1 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user1->id]);
    $reg1->forceFill(['status' => RegistrationStatus::PendingVerification->value])->save();

    // Pendaftar 2: Cancelled (tidak aktif, kuota dilepas)
    $user2 = User::factory()->umb()->create();
    $reg2 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user2->id]);
    $reg2->forceFill(['status' => RegistrationStatus::Cancelled->value, 'cancelled_at' => now()])->save();

    // Pendaftar 3 (user kita): mencoba mendaftar (1 aktif < 2) -> diterima!
    $reg3 = $this->action->handle($this->user, $event);

    expect($reg3)->toBeInstanceOf(Registration::class)
        ->and($reg3->status)->toBe(RegistrationStatus::Confirmed);
});

test('RegisterToEvent allows registration when event quota is null (unlimited) (BR-06)', function () {
    // Event kuota null (tidak terbatas)
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => null,
    ]);

    // 5 pendaftar aktif sebelumnya
    for ($i = 0; $i < 5; $i++) {
        $u = User::factory()->umb()->create();
        $r = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $u->id]);
        $r->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();
    }

    // Pendaftar ke-6 tetap diterima karena kuota null
    $reg = $this->action->handle($this->user, $event);

    expect($reg)->toBeInstanceOf(Registration::class)
        ->and($reg->status)->toBe(RegistrationStatus::Confirmed);
});

test('RegisterToEvent counts needs_revision as active toward quota (BR-06)', function () {
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => 2,
    ]);

    // 1 Confirmed + 1 NeedsRevision -> total 2 aktif
    $user1 = User::factory()->umb()->create();
    $reg1 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user1->id]);
    $reg1->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    $user2 = User::factory()->umb()->create();
    $reg2 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user2->id]);
    $reg2->forceFill(['status' => RegistrationStatus::NeedsRevision->value])->save();

    expect(fn () => $this->action->handle($this->user, $event))
        ->toThrow(RegistrationException::class, 'Kuota sudah penuh');
});

test('RegisterToEvent does not count rejected registrations toward quota (BR-06)', function () {
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => 2,
    ]);

    // 1 Confirmed + 1 Rejected -> hanya 1 aktif
    $user1 = User::factory()->umb()->create();
    $reg1 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user1->id]);
    $reg1->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    $user2 = User::factory()->umb()->create();
    $reg2 = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $user2->id]);
    $reg2->forceFill(['status' => RegistrationStatus::Rejected->value])->save();

    // User kita berhasil mendaftar karena slot ke-2 masih tersedia
    $reg3 = $this->action->handle($this->user, $event);

    expect($reg3)->toBeInstanceOf(Registration::class)
        ->and($reg3->status)->toBe(RegistrationStatus::Confirmed);
});

test('RegisterToEvent rejects re-registration if quota became full while user was cancelled (BR-06, BR-11)', function () {
    $event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'quota' => 1,
    ]);

    // User kita pernah daftar lalu dibatalkan
    $cancelledReg = Registration::factory()->create([
        'event_id' => $event->id,
        'user_id' => $this->user->id,
    ]);
    $cancelledReg->forceFill(['status' => RegistrationStatus::Cancelled->value, 'cancelled_at' => now()])->save();

    // User lain mendaftar dan mengambil 1 slot kuota yang tersisa
    $otherUser = User::factory()->umb()->create();
    $otherReg = Registration::factory()->create(['event_id' => $event->id, 'user_id' => $otherUser->id]);
    $otherReg->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    // User kita mencoba daftar ulang saat kuota sudah habis terisi orang lain -> ditolak penuh
    expect(fn () => $this->action->handle($this->user, $event))
        ->toThrow(RegistrationException::class, 'Kuota sudah penuh');
});

// --- SUB-STEP 8.2d TESTS: CABANG BERBAYAR/GRATIS + KODE UNIK + LOG TRANSISI (BR-08, BR-09) ---

test('RegisterToEvent rejects paid event when payment proof is missing (BR-08)', function () {
    $paidEvent = Event::factory()->published()->paid(40000)->create([
        'organization_id' => $this->org->id,
    ]);

    expect(fn () => $this->action->handle($this->user, $paidEvent, proof: null))
        ->toThrow(RegistrationException::class, 'Unggah bukti bayar untuk menyelesaikan pendaftaran.');
});

test('RegisterToEvent handles paid event with unique code and claims reserved code (BR-08, BR-09, D-04)', function () {
    $paidEvent = Event::factory()->published()->paid(35000, uniqueCode: true)->create([
        'organization_id' => $this->org->id,
    ]);

    $generator = app(UniqueCodeGenerator::class);

    // Simulasikan reservasi kode unik saat user membuka form pendaftaran (GET)
    $reservedCode = $generator->reserve($paidEvent, $this->user);
    expect($reservedCode)->toBeGreaterThan(0)
        ->and(Cache::has($generator->userKey($paidEvent, $this->user)))->toBeTrue();

    // User submit form dengan bukti bayar (POST)
    $proof = UploadedFile::fake()->image('bukti_bca.jpg', 600, 600)->size(500);
    $registration = $this->action->handle($this->user, $paidEvent, proof: $proof);

    // Verifikasi pendaftaran tersimpan
    expect($registration)->toBeInstanceOf(Registration::class)
        ->and($registration->status)->toBe(RegistrationStatus::PendingVerification)
        ->and($registration->unique_code)->toBe($reservedCode)
        ->and($registration->amount_due)->toBe(35000 + $reservedCode)
        ->and($registration->payment_proof_path)->not->toBeNull()
        ->and(strlen($registration->payment_proof_hash))->toBe(64)
        ->and($registration->proof_uploaded_at)->not->toBeNull()
        ->and($registration->consent_at)->not->toBeNull();

    // Verifikasi berkas tersimpan di disk privat
    expect(Storage::disk('proofs')->exists($registration->payment_proof_path))->toBeTrue();

    // Verifikasi key cache reservasi dibersihkan setelah klaim
    expect(Cache::has($generator->userKey($paidEvent, $this->user)))->toBeFalse()
        ->and(Cache::has($generator->codeKey($paidEvent, $reservedCode)))->toBeFalse();

    // Verifikasi log transisi status
    expect($registration->statusLogs)->toHaveCount(1)
        ->and($registration->statusLogs->first()->from_status)->toBeNull()
        ->and($registration->statusLogs->first()->to_status)->toBe(RegistrationStatus::PendingVerification->value)
        ->and($registration->statusLogs->first()->actor_id)->toBe($this->user->id);
});

test('RegisterToEvent handles paid event without unique code when use_unique_code is false (BR-08, BR-09)', function () {
    $paidEvent = Event::factory()->published()->paid(60000, uniqueCode: false)->create([
        'organization_id' => $this->org->id,
    ]);

    $proof = UploadedFile::fake()->image('bukti_mandiri.png', 500, 500)->size(400);
    $registration = $this->action->handle($this->user, $paidEvent, proof: $proof);

    expect($registration->status)->toBe(RegistrationStatus::PendingVerification)
        ->and($registration->unique_code)->toBeNull()
        ->and($registration->amount_due)->toBe(60000)
        ->and($registration->payment_proof_path)->not->toBeNull();
});

test('RegisterToEvent for free event ignores and cleans up proof if inadvertently uploaded (BR-08)', function () {
    $freeEvent = Event::factory()->published()->free()->create([
        'organization_id' => $this->org->id,
    ]);

    // Unggah bukti pada event gratis
    $unnecessaryProof = UploadedFile::fake()->image('bukti_iseng.jpg', 400, 400)->size(300);
    $registration = $this->action->handle($this->user, $freeEvent, proof: $unnecessaryProof);

    expect($registration->status)->toBe(RegistrationStatus::Confirmed)
        ->and($registration->amount_due)->toBe(0)
        ->and($registration->unique_code)->toBeNull()
        ->and($registration->payment_proof_path)->toBeNull()
        ->and($registration->payment_proof_hash)->toBeNull();

    // Pastikan tidak ada file yang tertinggal di disk proofs
    expect(Storage::disk('proofs')->allFiles())->toBeEmpty();
});

test('RegisterToEvent re-registration on paid event after cancellation preserves row and updates status (BR-07, BR-08, BR-11)', function () {
    $paidEvent = Event::factory()->published()->paid(45000, uniqueCode: true)->create([
        'organization_id' => $this->org->id,
    ]);

    // Registrasi awal yang dibatalkan
    $cancelledReg = Registration::factory()->create([
        'event_id' => $paidEvent->id,
        'user_id' => $this->user->id,
        'ticket_code' => 'TK-D9K49Q',
    ]);
    $cancelledReg->forceFill([
        'status' => RegistrationStatus::Cancelled->value,
        'cancelled_at' => now()->subDays(2),
    ])->save();

    $originalId = $cancelledReg->id;

    // Daftar ulang dengan bukti baru
    $proof = UploadedFile::fake()->image('bukti_re_register.jpg', 500, 500)->size(300);
    $reReg = $this->action->handle($this->user, $paidEvent, proof: $proof);

    expect($reReg->id)->toBe($originalId)
        ->and($reReg->ticket_code)->toBe('TK-D9K49Q') // Kode tiket tetap sama
        ->and($reReg->status)->toBe(RegistrationStatus::PendingVerification)
        ->and($reReg->cancelled_at)->toBeNull()
        ->and($reReg->amount_due)->toBeGreaterThanOrEqual(45000);

    // Verifikasi log transisi mencatat transisi cancelled -> pending_verification
    $lastLog = $reReg->statusLogs()->latest('id')->first();
    expect($lastLog->from_status)->toBe(RegistrationStatus::Cancelled->value)
        ->and($lastLog->to_status)->toBe(RegistrationStatus::PendingVerification->value)
        ->and($lastLog->note)->toContain('Pendaftaran ulang');
});

test('RegisterToEvent stores optional questionnaire answers as JSON array (v1.5)', function () {
    $answers = [
        'ukuran_kaos' => 'XL',
        'makanan_khusus' => 'Vegetarian',
        'kontak_darurat' => '081122334455',
    ];

    $registration = $this->action->handle($this->user, $this->event, answers: $answers);

    expect($registration->answers)->toBe($answers)
        ->and($registration->answers['ukuran_kaos'])->toBe('XL')
        ->and($registration->answers['makanan_khusus'])->toBe('Vegetarian');
});

// --- SUB-STEP 8.2e TESTS: PEMBERSIHAN FILE & NOTIFIKASI AFTER COMMIT (ARCH §7.4 #0 & #8) ---

test('RegisterToEvent dispatches RegistrationConfirmedNotification on free event after commit (M4)', function () {
    Notification::fake();

    $registration = $this->action->handle($this->user, $this->event);

    Notification::assertSentTo(
        $this->user,
        RegistrationConfirmedNotification::class,
        function (RegistrationConfirmedNotification $notification) use ($registration) {
            return $notification->registration->id === $registration->id
                && $notification->event->id === $this->event->id;
        }
    );

    Notification::assertNotSentTo($this->user, RegistrationSubmittedNotification::class);
});

test('RegisterToEvent dispatches RegistrationSubmittedNotification on paid event after commit (M3)', function () {
    Notification::fake();

    $paidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
    ]);

    $proof = UploadedFile::fake()->image('transfer.jpg', 500, 500)->size(400);
    $registration = $this->action->handle($this->user, $paidEvent, proof: $proof);

    Notification::assertSentTo(
        $this->user,
        RegistrationSubmittedNotification::class,
        function (RegistrationSubmittedNotification $notification) use ($registration, $paidEvent) {
            return $notification->registration->id === $registration->id
                && $notification->event->id === $paidEvent->id;
        }
    );

    Notification::assertNotSentTo($this->user, RegistrationConfirmedNotification::class);
});

test('RegisterToEvent does not dispatch notification when transaction fails', function () {
    Notification::fake();

    $draftEvent = Event::factory()->draft()->create([
        'organization_id' => $this->org->id,
    ]);

    try {
        $this->action->handle($this->user, $draftEvent);
    } catch (RegistrationException $e) {
        // Expected
    }

    Notification::assertNothingSent();
});

test('RegisterToEvent cleans up stored proof file when inner transaction fails on quota full (8.2e)', function () {
    $paidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'quota' => 1,
    ]);

    // Pendaftar lain sudah mengambil kuota 1
    $otherUser = User::factory()->umb()->create();
    $otherReg = Registration::factory()->create(['event_id' => $paidEvent->id, 'user_id' => $otherUser->id]);
    $otherReg->forceFill(['status' => RegistrationStatus::Confirmed->value])->save();

    // User kita mengunggah bukti pada event yang kuotanya penuh
    $proof = UploadedFile::fake()->image('bukti_telat.jpg', 500, 500)->size(500);

    try {
        $this->action->handle($this->user, $paidEvent, proof: $proof);
        test()->fail('Should have thrown full exception');
    } catch (RegistrationException $e) {
        expect($e->getErrorCode())->toBe('FULL')
            // File bukti bayar harus langsung dibersihkan dari disk privat (tidak meninggalkan file yatim)
            ->and(Storage::disk('proofs')->allFiles())->toBeEmpty();
    }
});

test('RegisterToEvent cleans up stored proof file when inner transaction fails on eligibility check (8.2e)', function () {
    $umbOnlyPaidEvent = Event::factory()->published()->paid(50000)->create([
        'organization_id' => $this->org->id,
        'audience' => Audience::UmbOnly->value,
    ]);

    $externalUser = User::factory()->external()->create([
        'email_verified_at' => now(),
        'phone' => '089988776655',
    ]);

    $proof = UploadedFile::fake()->image('bukti_external.jpg', 500, 500)->size(500);

    try {
        $this->action->handle($externalUser, $umbOnlyPaidEvent, proof: $proof);
        test()->fail('Should have thrown notEligible exception');
    } catch (RegistrationException $e) {
        expect($e->getErrorCode())->toBe('NOT_ELIGIBLE')
            ->and(Storage::disk('proofs')->allFiles())->toBeEmpty();
    }
});
