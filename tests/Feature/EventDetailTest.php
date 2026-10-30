<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\EligibilitySummary;

/*
|--------------------------------------------------------------------------
| F-17 Detail event
|--------------------------------------------------------------------------
*/

it('renders a published event with every documented block', function () {
    $event = Event::factory()->published()->paid(25_000)->create([
        'title' => 'Workshop UI/UX untuk Pemula',
        'summary' => 'Belajar dasar desain antarmuka.',
        'description' => "## Yang dipelajari\n\n- Riset pengguna\n- Wireframe",
        'skp_points' => 2,
        'certificate_provided' => true,
        'location_name' => 'Aula Kampus A',
        'location_address' => 'Jl. Meruya Selatan No. 1',
        'quota' => 50,
        'audience' => Audience::Public,
        'start_at' => now()->addDays(10)->setTime(9, 0),
        'end_at' => now()->addDays(10)->setTime(12, 0),
    ]);

    $user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->withoutVite();

    $response = $this->actingAs($user)->get('/e/'.$event->slug);

    $response->assertOk()
        ->assertSee('Workshop UI/UX untuk Pemula')
        ->assertSee($event->organization->name)
        ->assertSee('Rp 25.000')
        ->assertSee('SKP 2')
        ->assertSee('Sertifikat')
        ->assertSee('Aula Kampus A')
        ->assertSee('Jl. Meruya Selatan No. 1')
        ->assertSee('Buka di peta')
        ->assertSee('Sisa 50 dari 50')
        ->assertSee('Syarat peserta')
        ->assertSee('Terbuka untuk umum, termasuk peserta dari luar UMB.', false)
        ->assertSee('Tentang acara')
        ->assertSee('<h2>Yang dipelajari</h2>', false)
        ->assertSee('Daftar &amp; bayar', false)
        ->assertSee('og:url', false)
        ->assertSee('application/ld+json', false);
});

it('renders the registration window and duration', function () {
    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(10)->setTime(9, 0),
        'end_at' => now()->addDays(10)->setTime(12, 0),
        'registration_open_at' => now()->addDays(2),
        'registration_close_at' => now()->addDays(9)->setTime(23, 59),
    ]);

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('09.00')
        ->assertSee('12.00')
        ->assertSee('3 jam')
        ->assertSee('Dibuka')
        ->assertSee('ditutup');
});

it('renders safe markdown and strips raw html', function () {
    $event = Event::factory()->published()->create([
        'description' => "**Penting** <script>alert('xss')</script>\n\n- satu\n- dua",
    ]);

    $this->withoutVite();

    $html = $this->get('/e/'.$event->slug)->assertOk()->getContent();

    expect($html)->toContain('<strong>Penting</strong>')
        ->and($html)->not->toContain("<script>alert('xss')</script>")
        ->and($html)->toContain('<li>satu</li>');
});

it('renders the event structured data', function () {
    $event = Event::factory()->published()->paid(50_000)->create([
        'title' => 'Seminar Data',
        'start_at' => now()->addDays(5)->setTime(13, 0),
        'end_at' => now()->addDays(5)->setTime(16, 0),
    ]);

    $this->withoutVite();

    $html = $this->get('/e/'.$event->slug)->assertOk()->getContent();

    preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $matches);

    expect($matches)->not->toBeEmpty();

    $data = json_decode($matches[1], true);

    expect($data['@type'])->toBe('Event')
        ->and($data['name'])->toBe('Seminar Data')
        ->and($data['offers']['price'])->toBe(50_000)
        ->and($data['offers']['priceCurrency'])->toBe('IDR')
        ->and($data['eventAttendanceMode'])->toBe('https://schema.org/OfflineEventAttendanceMode');
});

it('shows the poster with a zoom modal when available', function () {
    $event = Event::factory()->published()->create(['poster_path' => 'posters/demo.jpg']);

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('posters/demo.jpg', false)
        ->assertSee('og:image', false)
        ->assertSee('summary_large_image', false)
        ->assertSee('role="dialog"', false);
});

/*
|--------------------------------------------------------------------------
| Visibilitas (draft, hidden, cancelled)
|--------------------------------------------------------------------------
*/

it('hides a draft event from the public', function () {
    $event = Event::factory()->draft()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)->assertNotFound();
});

it('lets an organisation member preview a draft event', function () {
    $organization = Organization::factory()->create();
    $organizer = User::factory()->admin()->create();

    OrganizationMember::factory()->owner()->create([
        'organization_id' => $organization->id,
        'user_id' => $organizer->id,
    ]);

    $event = Event::factory()->draft()->create(['organization_id' => $organization->id]);

    $this->withoutVite();

    $this->actingAs($organizer)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Masih draf')
        ->assertSee('Ubah acara')
        ->assertSee('Lihat peserta');
});

it('hides a moderated event but shows the reason to a superadmin', function () {
    $event = Event::factory()->hidden()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)->assertNotFound();

    $this->actingAs(User::factory()->superadmin()->create())
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Disembunyikan dari publik');
});

it('hides a cancelled event without registrants but keeps one with registrants', function () {
    $withoutRegistrants = Event::factory()->cancelled()->create();
    $withRegistrants = Event::factory()->cancelled()->create();

    Registration::factory()->confirmed()->create(['event_id' => $withRegistrants->id]);

    $this->withoutVite();

    $this->get('/e/'.$withoutRegistrants->slug)->assertNotFound();

    $this->get('/e/'.$withRegistrants->slug)
        ->assertOk()
        ->assertSee('Acara dibatalkan');
});

/*
|--------------------------------------------------------------------------
| CTA evaluasi 11 state (Step 7.5b)
|--------------------------------------------------------------------------
*/

it('disables the call to action for a finished event', function () {
    $event = Event::factory()->ended()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Acara selesai')
        ->assertSee('Pendaftaran ditutup (acara selesai)')
        ->assertSee('Acara ini sudah selesai.');
});

it('disables the call to action when the quota is full', function () {
    $event = Event::factory()->full(2)->create();
    $user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Kuota penuh')
        ->assertSee('Penuh');
});

it('disables the call to action before the window opens', function () {
    $event = Event::factory()->windowNotOpen()->create();
    $user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Pendaftaran dibuka');
});

it('disables the call to action after the window closes', function () {
    $event = Event::factory()->windowClosed()->create();
    $user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Pendaftaran ditutup');
});

it('offers a free registration link for an open free event', function () {
    $event = Event::factory()->published()->free()->create();
    $user = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'phone' => '081234567890',
    ]);

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Daftar')
        ->assertSee('/e/'.$event->slug.'/daftar', false);
});

it('shows login CTA for a guest visiting an open event', function () {
    $event = Event::factory()->published()->free()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Masuk untuk daftar')
        ->assertSee('/login?redirect=', false);
});

it('keeps the registration form route reachable for verified users', function () {
    $event = Event::factory()->published()->create();
    $user = User::factory()->umb()->create();

    $this->withoutVite();

    $this->actingAs($user)
        ->get('/e/'.$event->slug.'/daftar')
        ->assertOk()
        ->assertSee('Formulir pendaftaran segera hadir');
});

/*
|--------------------------------------------------------------------------
| Rahasia: link meeting & grup WhatsApp
|--------------------------------------------------------------------------
*/

it('never exposes the meeting url or the whatsapp group link', function () {
    $event = Event::factory()->published()->online()->create([
        'wa_group_link' => 'https://chat.whatsapp.com/RAHASIA123',
    ]);

    $this->withoutVite();

    $html = $this->get('/e/'.$event->slug)->assertOk()->getContent();

    expect($html)->not->toContain('zoom.us')
        ->and($html)->not->toContain('chat.whatsapp.com')
        ->and($html)->toContain('Link meeting dikirim setelah pendaftaranmu terkonfirmasi.')
        ->and($html)->toContain('Link grup WhatsApp muncul setelah pendaftaranmu terkonfirmasi.');
});

it('never shows the bank account on the detail page', function () {
    $event = Event::factory()->published()->paid(30_000)->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertDontSee($event->payment_account_number)
        ->assertDontSee('Nomor rekening');
});

/*
|--------------------------------------------------------------------------
| Kalimat syarat peserta (BR-04)
|--------------------------------------------------------------------------
*/

it('describes the audience in one sentence', function () {
    $public = Event::factory()->published()->create(['audience' => Audience::Public]);
    $umb = Event::factory()->published()->create(['audience' => Audience::UmbOnly]);

    $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
    $program = StudyProgram::factory()->for($faculty)->create(['name' => 'Teknik Informatika']);

    $restricted = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$program], cohortMin: 2023, cohortMax: 2024)
        ->create();

    expect(EligibilitySummary::for($public))->toBe('Terbuka untuk umum, termasuk peserta dari luar UMB.')
        ->and(EligibilitySummary::for($umb))->toBe('Khusus mahasiswa Universitas Mercu Buana.')
        ->and(EligibilitySummary::for($restricted))->toContain('Khusus: Teknik Informatika')
        ->and(EligibilitySummary::for($restricted))->toContain('angkatan 2023–2024');
});

it('renders the eligibility sentence for a restricted event', function () {
    $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
    $program = StudyProgram::factory()->for($faculty)->create(['name' => 'Sistem Informasi']);

    $event = Event::factory()->published()
        ->restrictedTo(studyPrograms: [$program], cohortMin: 2022)
        ->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Sistem Informasi')
        ->assertSee('angkatan 2022 ke atas');
});

/*
|--------------------------------------------------------------------------
| Format online & hybrid
|--------------------------------------------------------------------------
*/

it('describes an online event without a physical address', function () {
    $event = Event::factory()->published()->online()->create();

    $this->withoutVite();

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertSee('Daring')
        ->assertSee('Pelaksanaan')
        ->assertDontSee('Buka di peta');
});

it('shows the format label for a hybrid event', function () {
    $event = Event::factory()->published()->hybrid()->create(['format' => EventFormat::Hybrid]);

    $this->withoutVite();

    $this->get('/e/'.$event->slug)->assertOk()->assertSee('Hibrida');
});
