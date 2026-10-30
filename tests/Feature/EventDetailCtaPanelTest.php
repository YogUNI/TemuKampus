<?php

use App\Enums\Audience;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| F-17 Detail Event — Panel CTA (Step 7.5c: 11 State CTA & Edge Cases)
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
it('renders state 1 (EventCancelled) with cancellation alert and ticket link for registered user', function () {
    $event = Event::factory()->cancelled()->create();
    $registeredUser = makeCompleteTestUser();
    Registration::factory()->confirmed()->create([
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

it('renders state 1 (EventCancelled) for unregistered visitor with cancellation banner and no ticket CTA', function () {
    $event = Event::factory()->cancelled()->create();
    // Harus ada pendaftar lain agar halaman tidak 404 bagi publik
    Registration::factory()->confirmed()->create(['event_id' => $event->id]);
    $visitor = makeCompleteTestUser();

    $this->withoutVite();

    $this->actingAs($visitor)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Acara dibatalkan')
        ->assertSee('Event ini dibatalkan oleh penyelenggara.')
        ->assertDontSee('Lihat tiket')
        ->assertDontSee('/e/'.$event->slug.'/daftar', false);
});

// 2. Event berakhir
it('renders state 2 (EventEnded) with disabled CTA and past notice for unregistered visitor', function () {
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

it('renders state 2 (EventEnded) with ticket link when user was already registered', function () {
    $event = Event::factory()->ended()->create();
    $user = makeCompleteTestUser();
    Registration::factory()->confirmed()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-ENDED-TICKET',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Pendaftaran ditutup (acara selesai)')
        ->assertSee('Acara ini sudah selesai.')
        ->assertSee('Lihat tiket')
        ->assertSee('/tiket/TK-ENDED-TICKET', false);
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
it('renders state 6 (AlreadyRegistered) with ticket link and confirmed status pill', function () {
    $event = Event::factory()->published()->create();
    $user = makeCompleteTestUser();
    Registration::factory()->confirmed()->create([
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

it('renders state 6 (AlreadyRegistered) with status pill for pending verification registration', function () {
    $event = Event::factory()->published()->paid(50_000)->create();
    $user = makeCompleteTestUser();
    Registration::factory()->pending()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-PENDING-99',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Lihat tiket')
        ->assertSee('/tiket/TK-PENDING-99', false)
        ->assertSee('Kamu sudah terdaftar di event ini.')
        ->assertSee('Menunggu verifikasi')
        ->assertDontSee('/e/'.$event->slug.'/daftar', false);
});

it('renders state 6 (AlreadyRegistered) with status pill for needs revision registration', function () {
    $event = Event::factory()->published()->paid(50_000)->create();
    $user = makeCompleteTestUser();
    Registration::factory()->needsRevision()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-REVISION-99',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Lihat tiket')
        ->assertSee('/tiket/TK-REVISION-99', false)
        ->assertSee('Kamu sudah terdaftar di event ini.')
        ->assertSee('Perlu revisi')
        ->assertDontSee('/e/'.$event->slug.'/daftar', false);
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

// 7. Tidak eligible (restricted / UMB only)
it('renders state 7 (NotEligible) when non-UMB external user views UMB only event', function () {
    $event = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);
    $externalUser = User::factory()->external()->create([
        'email_verified_at' => now(),
        'phone' => '081234567899',
        'institution_name' => 'Universitas Indonesia',
    ]);

    $this->withoutVite();

    $this->actingAs($externalUser)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Tidak memenuhi syarat')
        ->assertSee('Event ini khusus mahasiswa Universitas Mercu Buana.')
        ->assertSee('Lihat event yang cocok untukmu')
        ->assertSee(route('events.index', ['cocok' => 1]), false);
});

it('renders state 7 (NotEligible) with specific reason when student is from different prodi', function () {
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

it('renders state 7 (NotEligible) when student is outside the allowed cohort range', function () {
    $faculty = Faculty::factory()->create();
    $prodi = StudyProgram::factory()->for($faculty)->create(['name' => 'Teknik Informatika']);

    $event = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$prodi], cohortMin: 2023, cohortMax: 2024)
        ->create();

    // Mahasiswa angkatan 2021 (di luar 2023-2024)
    $userOlderCohort = makeCompleteTestUser([
        'study_program_id' => $prodi->id,
        'cohort_year' => 2021,
    ]);

    $this->withoutVite();

    $this->actingAs($userOlderCohort)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Tidak memenuhi syarat')
        ->assertSee('angkatan 2023–2024')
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

// Edge Case: Re-registrasi setelah membatalkan tiket (BR-12 & F-22)
it('allows re-registration (state 11 Open) when user previously cancelled their ticket', function () {
    $event = Event::factory()->published()->free()->create(['quota' => 50]);
    $user = makeCompleteTestUser();

    // Pendaftaran terdahulu yang sudah dibatalkan peserta
    Registration::factory()->cancelled()->create([
        'event_id' => $event->id,
        'user_id' => $user->id,
        'ticket_code' => 'TK-CAN-01',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Daftar')
        ->assertSee('/e/'.$event->slug.'/daftar', false)
        ->assertDontSee('Lihat tiket');
});

/*
|--------------------------------------------------------------------------
| Edge Cases Visibilitas Event (F-17 & PRD FR-CAT-009)
|--------------------------------------------------------------------------
*/

it('hides draft event from public and standard student, but allows organizer and superadmin', function () {
    $org = Organization::factory()->create();
    $event = Event::factory()->draft()->create(['organization_id' => $org->id]);

    $organizer = User::factory()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $organizer->id,
    ]);
    $superadmin = User::factory()->superadmin()->create();
    $regularStudent = makeCompleteTestUser();

    $this->withoutVite();

    // 1. Publik / Guest -> 404
    $this->get('/e/'.$event->slug)->assertNotFound();

    // 2. Mahasiswa biasa (bukan panitia pengelola) -> 404
    $this->actingAs($regularStudent)->get('/e/'.$event->slug)->assertNotFound();

    // 3. Panitia pengelola organisasi -> 200 OK
    $this->actingAs($organizer)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Masih draf')
        ->assertSee('Ubah acara')
        ->assertSee('Lihat peserta');

    // 4. Superadmin -> 200 OK
    $this->actingAs($superadmin)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Masih draf');
});

it('hides moderated/hidden event from public and standard student, but allows organizer and superadmin with reason', function () {
    $org = Organization::factory()->create();
    $event = Event::factory()->hidden()->create([
        'organization_id' => $org->id,
    ]);

    $organizer = User::factory()->admin()->create();
    OrganizationMember::factory()->owner()->create([
        'organization_id' => $org->id,
        'user_id' => $organizer->id,
    ]);
    $superadmin = User::factory()->superadmin()->create();
    $regularStudent = makeCompleteTestUser();

    $this->withoutVite();

    // 1. Publik / Guest -> 404
    $this->get('/e/'.$event->slug)->assertNotFound();

    // 2. Mahasiswa biasa -> 404
    $this->actingAs($regularStudent)->get('/e/'.$event->slug)->assertNotFound();

    // 3. Panitia pengelola -> 200 OK
    $this->actingAs($organizer)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Disembunyikan dari publik')
        ->assertSee('Dilaporkan karena judul menyesatkan.');

    // 4. Superadmin -> 200 OK
    $this->actingAs($superadmin)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Disembunyikan dari publik')
        ->assertSee('Dilaporkan karena judul menyesatkan.');
});

it('hides cancelled event without registrants from public, but keeps cancelled event with registrants accessible', function () {
    $cancelledEmpty = Event::factory()->cancelled()->create();
    $cancelledWithRegistrant = Event::factory()->cancelled()->create();
    Registration::factory()->confirmed()->create(['event_id' => $cancelledWithRegistrant->id]);

    $this->withoutVite();

    // Event dibatalkan tanpa pendaftar -> 404
    $this->get('/e/'.$cancelledEmpty->slug)->assertNotFound();

    // Event dibatalkan yang sudah ada pendaftar -> 200 OK dengan banner pembatalan
    $this->get('/e/'.$cancelledWithRegistrant->slug)
        ->assertOk()
        ->assertSee('Acara dibatalkan')
        ->assertSee('Pendaftaran tidak lagi dibuka');
});

/*
|--------------------------------------------------------------------------
| Keamanan Kontak & Tautan Daring (BR-13)
|--------------------------------------------------------------------------
*/

it('strictly protects whatsapp group link and online url across all non-confirmed roles and statuses', function () {
    $event = Event::factory()->published()->online()->create([
        'wa_group_link' => 'https://chat.whatsapp.com/CONFIDENTIAL-SECRET-WA',
        'online_url' => 'https://zoom.us/j/CONFIDENTIAL-SECRET-ZOOM',
    ]);

    $this->withoutVite();

    // 1. Guest
    $guestHtml = $this->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($guestHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($guestHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');

    // 2. Unregistered user
    $unregisteredUser = makeCompleteTestUser();
    $unregHtml = $this->actingAs($unregisteredUser)->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($unregHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($unregHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');

    // 3. User dengan status pending_verification
    $pendingUser = makeCompleteTestUser();
    Registration::factory()->pending()->create(['event_id' => $event->id, 'user_id' => $pendingUser->id]);
    $pendingHtml = $this->actingAs($pendingUser)->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($pendingHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($pendingHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');

    // 4. User dengan status needs_revision
    $revisionUser = makeCompleteTestUser();
    Registration::factory()->needsRevision()->create(['event_id' => $event->id, 'user_id' => $revisionUser->id]);
    $revisionHtml = $this->actingAs($revisionUser)->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($revisionHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($revisionHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');

    // 5. User dengan status rejected
    $rejectedUser = makeCompleteTestUser();
    Registration::factory()->rejected()->create(['event_id' => $event->id, 'user_id' => $rejectedUser->id]);
    $rejectedHtml = $this->actingAs($rejectedUser)->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($rejectedHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($rejectedHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');

    // 6. User dengan status cancelled
    $cancelledUser = makeCompleteTestUser();
    Registration::factory()->cancelled()->create(['event_id' => $event->id, 'user_id' => $cancelledUser->id]);
    $cancelledHtml = $this->actingAs($cancelledUser)->get('/e/'.$event->slug)->assertOk()->getContent();
    expect($cancelledHtml)->not->toContain('CONFIDENTIAL-SECRET-WA')
        ->and($cancelledHtml)->not->toContain('CONFIDENTIAL-SECRET-ZOOM');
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
