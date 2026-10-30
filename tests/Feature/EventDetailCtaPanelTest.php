<?php

use App\Models\Event;
use App\Models\Faculty;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| F-17 Detail Event — Panel CTA (Step 7.5b)
|--------------------------------------------------------------------------
*/

function makeCompleteTestUser(array $attributes = []): User
{
    $prodi = StudyProgram::query()->first() ?? StudyProgram::factory()->create();

    return User::factory()->umb()->create(array_merge([
        'email_verified_at' => now(),
        'phone' => '081234567890',
        'study_program_id' => $prodi->id,
        'cohort_year' => 2024,
    ], $attributes));
}

// 1. Event dibatalkan
it('renders state 1 (EventCancelled) with cancellation alert and no registration CTA', function () {
    $event = Event::factory()->cancelled()->create();
    $registeredUser = makeCompleteTestUser();
    $reg = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $registeredUser->id,
        'ticket_code' => 'TK-CANCELLED-01',
    ]);

    $this->withoutVite();

    $this->actingAs($registeredUser)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Dibatalkan')
        ->assertSee('Event ini dibatalkan oleh penyelenggara.')
        ->assertSee('Lihat tiket')
        ->assertSee('/tiket/TK-CANCELLED-01', false)
        ->assertDontSee('/e/'.$event->slug.'/daftar', false);
});

// 2. Event berakhir
it('renders state 2 (EventEnded) with disabled CTA and past notice', function () {
    $event = Event::factory()->ended()->create();
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Pendaftaran ditutup (acara selesai)')
        ->assertSee('Acara ini sudah selesai.')
        ->assertSee('Acara selesai');
});

// 3. Guest (belum login)
it('renders state 3 (Guest) with login CTA pointing to login with redirect', function () {
    $event = Event::factory()->published()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Masuk untuk daftar')
        ->assertSee('Masuk dengan akunmu untuk mendaftar event ini.')
        ->assertSee(route('login', ['redirect' => url('/e/'.$event->slug)]), false);
});

// 4. Email belum terverifikasi
it('renders state 4 (UnverifiedEmail) with verification CTA', function () {
    $event = Event::factory()->published()->create();
    $unverifiedUser = User::factory()->umb()->unverified()->create();

    $this->withoutVite();

    $this->actingAs($unverifiedUser)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Verifikasi email dulu')
        ->assertSee('Verifikasi emailmu dulu untuk mendaftar event.')
        ->assertSee(route('verification.notice'), false);
});

// 5. Profil belum lengkap (belum isi nomor telepon)
it('renders state 5 (IncompleteProfile) with complete profile CTA', function () {
    $event = Event::factory()->published()->create();
    $incompleteUser = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => null,
    ]);

    $this->withoutVite();

    $this->actingAs($incompleteUser)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Lengkapi profil')
        ->assertSee('Lengkapi profilmu dulu (nomor WhatsApp) sebelum mendaftar.')
        ->assertSee(route('profile.show'), false);
});

// 6. Sudah punya tiket aktif
it('renders state 6 (AlreadyRegistered) with ticket link and status pill', function () {
    $event = Event::factory()->published()->create();
    $user = makeCompleteTestUser();
    $reg = Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-ACTIVE-99',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Lihat tiket')
        ->assertSee('/tiket/TK-ACTIVE-99', false)
        ->assertSee('Kamu sudah terdaftar di event ini.')
        ->assertSee('Terkonfirmasi');
});

it('renders state 6 (AlreadyRegistered) with rejection notice when rejected', function () {
    $event = Event::factory()->published()->create();
    $user = makeCompleteTestUser();
    Registration::factory()->rejected()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-REJECTED-01',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Lihat tiket')
        ->assertSee('Pendaftaranmu ditolak panitia')
        ->assertSee($event->organization->name);
});

// 7. Tidak eligible (restricted)
it('renders state 7 (NotEligible) with specific reason and match events link', function () {
    $faculty = Faculty::factory()->create(['name' => 'Fakultas Desain']);
    $prodi = StudyProgram::factory()->for($faculty)->create(['name' => 'Desain Produk']);

    $event = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$prodi])
        ->create();

    // User dari prodi lain
    $userFaculty = Faculty::factory()->create(['name' => 'FASILKOM']);
    $userProdi = StudyProgram::factory()->for($userFaculty)->create(['name' => 'Sistem Informasi']);
    $user = makeCompleteTestUser(['study_program_id' => $userProdi->id]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Tidak memenuhi syarat')
        ->assertSee('Desain Produk')
        ->assertSee('Lihat event yang cocok untukmu')
        ->assertSee(route('events.index', ['cocok' => 1]), false);
});

// 8. Pendaftaran belum dibuka
it('renders state 8 (NotOpenYet) with disabled CTA and opening time', function () {
    $event = Event::factory()->windowNotOpen()->create();
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Belum dibuka')
        ->assertSee('Pendaftaran dibuka pada');
});

// 9. Pendaftaran sudah ditutup
it('renders state 9 (RegistrationClosed) with closed CTA and message', function () {
    $event = Event::factory()->windowClosed()->create();
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Pendaftaran ditutup')
        ->assertSee('Pendaftaran sudah ditutup.');
});

// 10. Kuota penuh
it('renders state 10 (QuotaFull) with full badge and other events link', function () {
    $event = Event::factory()->full(3)->create();
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Kuota penuh')
        ->assertSee('Kuota sudah penuh. Lihat event lain yang cocok untukmu.')
        ->assertSee('Lihat event lain yang cocok untukmu')
        ->assertSee(route('events.index'), false);
});

// 11. Open (bisa mendaftar)
it('renders state 11 (Open) with active "Daftar" button for free event', function () {
    $event = Event::factory()->published()->free()->create(['quota' => 50]);
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Daftar')
        ->assertSee('/e/'.$event->slug.'/daftar', false);
});

it('renders state 11 (Open) with active "Daftar & bayar" button for paid event', function () {
    $event = Event::factory()->published()->paid(35_000)->create(['quota' => 50]);
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Daftar &amp; bayar', false)
        ->assertSee('Rp 35.000')
        ->assertSee('/e/'.$event->slug.'/daftar', false);
});

// Keamanan (BR-13)
it('does not expose whatsapp group link or meeting url in HTML to non-confirmed users', function () {
    $event = Event::factory()->published()->online()->create([
        'wa_group_link' => 'https://chat.whatsapp.com/CONFIDENTIAL-WA-123',
        'online_url' => 'https://zoom.us/j/CONFIDENTIAL-ZOOM-456',
    ]);
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $html = $this->actingAs($user)->get('/e/'.$event->slug)->assertOk()->getContent();

    expect($html)->not->toContain('CONFIDENTIAL-WA-123')
        ->and($html)->not->toContain('CONFIDENTIAL-ZOOM-456');
});

// Mobile Sticky CTA bar tests
it('renders mobile sticky bar with quick action buttons', function () {
    $event = Event::factory()->published()->paid(20_000)->create();
    $user = makeCompleteTestUser();

    $this->withoutVite();

    $res = $this->actingAs($user)->get('/e/'.$event->slug);

    $res->assertOk()
        ->assertSee('fixed inset-x-0 z-30 border-t', false)
        ->assertSee('Rp 20.000');
});
