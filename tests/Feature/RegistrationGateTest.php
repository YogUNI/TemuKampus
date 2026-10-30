<?php

use App\Enums\Audience;
use App\Enums\RegistrationGateState;
use App\Models\Event;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\RegistrationGate;

/*
|--------------------------------------------------------------------------
| RegistrationGate Service Tests (docs/01-PRD.md §7.4.1, F-17)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    $this->gate = app(RegistrationGate::class);
});

// Helper membuat user UMB lengkap
function makeCompleteUmbUser(array $attributes = []): User
{
    $prodi = StudyProgram::query()->first() ?? StudyProgram::factory()->create();

    return User::factory()->umb()->create(array_merge([
        'name' => 'Budi Santoso',
        'email_verified_at' => now(),
        'phone' => '081234567890',
        'study_program_id' => $prodi->id,
        'cohort_year' => 2024,
    ], $attributes));
}

it('resolves state 1 (EventCancelled) when event is cancelled', function () {
    $event = Event::factory()->cancelled()->create();
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::EventCancelled)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->message)->toContain('dibatalkan oleh penyelenggara')
        ->and($result->actionUrl)->toBeNull();
});

it('resolves state 2 (EventEnded) when event has ended', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->subDays(2),
        'end_at' => now()->subDay(),
    ]);
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::EventEnded)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Pendaftaran ditutup (acara selesai)')
        ->and($result->actionUrl)->toBeNull();
});

it('resolves state 3 (Guest) when user is null', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);

    $result = $this->gate->check($event, null);

    expect($result->state)->toBe(RegistrationGateState::Guest)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Masuk untuk daftar')
        ->and($result->actionUrl)->toContain('/login?redirect=');
});

it('resolves state 4 (UnverifiedEmail) when user has unverified email', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $user = User::factory()->unverified()->create();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::UnverifiedEmail)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Verifikasi email dulu')
        ->and($result->actionUrl)->toContain(route('verification.notice'));
});

it('resolves state 5 (IncompleteProfile) when user profile is missing required fields', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    // Profil tanpa nomor telepon
    $user = User::factory()->create([
        'email_verified_at' => now(),
        'phone' => null,
    ]);

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::IncompleteProfile)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Lengkapi profil')
        ->and($result->actionUrl)->toContain(route('profile.show'));
});

it('resolves state 6 (AlreadyRegistered) when user has active registration', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $user = makeCompleteUmbUser();

    $registration = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::AlreadyRegistered)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Lihat tiket')
        ->and($result->registration?->id)->toBe($registration->id)
        ->and($result->actionUrl)->toContain('/tiket/'.$registration->ticket_code);
});

it('resolves state 6 (AlreadyRegistered) with rejection message when user registration was rejected', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $user = makeCompleteUmbUser();

    $registration = Registration::factory()->rejected()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::AlreadyRegistered)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->message)->toContain('Pendaftaranmu ditolak panitia')
        ->and($result->actionUrl)->toContain('/tiket/'.$registration->ticket_code);
});

it('resolves state 7 (NotEligible) when external user views UMB only event', function () {
    $event = Event::factory()->published()->create([
        'audience' => Audience::UmbOnly,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $externalUser = User::factory()->external()->create([
        'email_verified_at' => now(),
        'phone' => '089999999999',
        'institution_name' => 'Universitas Lain',
    ]);

    $result = $this->gate->check($event, $externalUser);

    expect($result->state)->toBe(RegistrationGateState::NotEligible)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->message)->toBe('Event ini khusus mahasiswa Universitas Mercu Buana.');
});

it('resolves state 7 (NotEligible) when student does not match restricted prodi or cohort', function () {
    $prodiTI = StudyProgram::factory()->create(['name' => 'Teknik Informatika', 'code' => '415']);
    $prodiSI = StudyProgram::factory()->create(['name' => 'Sistem Informasi', 'code' => '418']);

    $event = Event::factory()->published()->create([
        'audience' => Audience::Restricted,
        'cohort_min' => 2023,
        'cohort_max' => 2024,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $event->studyPrograms()->attach($prodiTI->id);

    // Mahasiswa Sistem Informasi angkatan 2024 -> salah prodi
    $userWrongProdi = makeCompleteUmbUser([
        'study_program_id' => $prodiSI->id,
        'cohort_year' => 2024,
    ]);

    $result1 = $this->gate->check($event, $userWrongProdi);

    expect($result1->state)->toBe(RegistrationGateState::NotEligible)
        ->and($result1->canRegister)->toBeFalse()
        ->and($result1->message)->toContain('Teknik Informatika');

    // Mahasiswa Teknik Informatika angkatan 2021 -> salah angkatan
    $userWrongCohort = makeCompleteUmbUser([
        'study_program_id' => $prodiTI->id,
        'cohort_year' => 2021,
    ]);

    $result2 = $this->gate->check($event, $userWrongCohort);

    expect($result2->state)->toBe(RegistrationGateState::NotEligible)
        ->and($result2->canRegister)->toBeFalse()
        ->and($result2->message)->toContain('angkatan 2023–2024');
});

it('resolves state 8 (NotOpenYet) when registration opening date is in the future', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(10),
        'end_at' => now()->addDays(10)->addHours(2),
        'registration_open_at' => now()->addDays(3),
    ]);
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::NotOpenYet)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toContain('Dibuka pada')
        ->and($result->message)->toContain('Pendaftaran dibuka pada');
});

it('resolves state 9 (RegistrationClosed) when registration closing date has passed', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'registration_close_at' => now()->subHour(),
    ]);
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::RegistrationClosed)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Pendaftaran ditutup')
        ->and($result->message)->toBe('Pendaftaran sudah ditutup.');
});

it('resolves state 10 (QuotaFull) when event registrations have reached quota', function () {
    $event = Event::factory()->published()->create([
        'quota' => 2,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);
    $event->registrations_count = 2;
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::QuotaFull)
        ->and($result->canRegister)->toBeFalse()
        ->and($result->label)->toBe('Kuota penuh')
        ->and($result->message)->toContain('Kuota sudah penuh');
});

it('resolves state 11 (Open) for free event with label Daftar', function () {
    $event = Event::factory()->published()->free()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'quota' => 50,
    ]);
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::Open)
        ->and($result->canRegister)->toBeTrue()
        ->and($result->label)->toBe('Daftar')
        ->and($result->actionUrl)->toContain('/e/'.$event->slug.'/daftar');
});

it('resolves state 11 (Open) for paid event with label Daftar & bayar', function () {
    $event = Event::factory()->published()->paid(50_000)->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'quota' => 50,
    ]);
    $user = makeCompleteUmbUser();

    $result = $this->gate->check($event, $user);

    expect($result->state)->toBe(RegistrationGateState::Open)
        ->and($result->canRegister)->toBeTrue()
        ->and($result->label)->toBe('Daftar & bayar')
        ->and($result->actionUrl)->toContain('/e/'.$event->slug.'/daftar');
});

it('strictly follows the priority order of evaluation from PRD 7.4.1', function () {
    // Event dibatalkan, sudah selesai, belum login, kuota 0
    $event = Event::factory()->cancelled()->create([
        'start_at' => now()->subDays(5),
        'end_at' => now()->subDays(4),
        'quota' => 0,
    ]);

    // Kondisi 1 (EventCancelled) harus menang atas Kondisi 2 (EventEnded) dan Kondisi 3 (Guest)
    $resultGuest = $this->gate->check($event, null);
    expect($resultGuest->state)->toBe(RegistrationGateState::EventCancelled);

    // Event berakhir harus menang atas status guest
    $eventEnded = Event::factory()->published()->create([
        'start_at' => now()->subDays(5),
        'end_at' => now()->subDays(4),
    ]);
    $resultEnded = $this->gate->check($eventEnded, null);
    expect($resultEnded->state)->toBe(RegistrationGateState::EventEnded);
});

it('allows re-registration if prior registration was cancelled and window is still open', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
        'quota' => 50,
    ]);
    $user = makeCompleteUmbUser();

    // Pendaftaran terdahulu yang sudah dibatalkan peserta
    Registration::factory()->cancelled()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
    ]);

    $result = $this->gate->check($event, $user);

    // Pembatalan membebaskan kuota dan mengizinkan user mendaftar lagi (F-22)
    expect($result->state)->toBe(RegistrationGateState::Open)
        ->and($result->canRegister)->toBeTrue()
        ->and($result->is(RegistrationGateState::Open))->toBeTrue()
        ->and($result->can_register)->toBeTrue()
        ->and($result->action_url)->toBe($result->actionUrl);
});

it('attaches existing registration to EventCancelled and EventEnded result if user already registered', function () {
    $user = makeCompleteUmbUser();

    // Cancelled event dengan registrasi
    $cancelledEvent = Event::factory()->cancelled()->create();
    $reg1 = Registration::factory()->confirmed()->create([
        'event_id' => $cancelledEvent->id,
        'user_id' => $user->id,
    ]);

    $res1 = $this->gate->check($cancelledEvent, $user);
    expect($res1->state)->toBe(RegistrationGateState::EventCancelled)
        ->and($res1->registration?->id)->toBe($reg1->id);

    // Ended event dengan registrasi
    $endedEvent = Event::factory()->published()->create([
        'start_at' => now()->subDays(3),
        'end_at' => now()->subDay(),
    ]);
    $reg2 = Registration::factory()->confirmed()->create([
        'event_id' => $endedEvent->id,
        'user_id' => $user->id,
    ]);

    $res2 = $this->gate->check($endedEvent, $user);
    expect($res2->state)->toBe(RegistrationGateState::EventEnded)
        ->and($res2->registration?->id)->toBe($reg2->id);
});
