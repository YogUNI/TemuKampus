<?php

use App\Enums\Audience;
use App\Models\Category;
use App\Models\Event;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| F-15 Beranda
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Cache::flush();
});

/**
 * Ambil potongan HTML section hero.
 */
function heroSection(string $html): string
{
    $start = strpos($html, 'Poster acara terdekat');
    if ($start === false) {
        $start = strpos($html, 'Belum ada acara');
    }
    $end = strpos($html, 'judul-segera');

    if ($start === false || $end === false) {
        return '';
    }

    return substr($html, $start, $end - $start);
}

/**
 * Ambil potongan HTML section "Ber-SKP".
 */
function skpSection(string $html): string
{
    $start = strpos($html, 'judul-skp');

    if ($start === false) {
        return '';
    }

    return substr($html, $start);
}

/**
 * Ambil hanya potongan HTML section "Segera berlangsung" agar assertion tidak
 * ikut menghitung kartu di hero dan section lain (seperti "Cocok untuk kamu" dan "Ber-SKP").
 */
function upcomingSection(string $html): string
{
    $start = strpos($html, 'judul-segera');

    if ($start === false) {
        return '';
    }

    // Batas akhir = penanda section berikutnya yang paling dekat setelah "Segera
    // berlangsung" (kategori, terbaru, cocok untuk kamu, atau ber-SKP).
    $end = false;

    foreach (['judul-kategori', 'judul-terbaru', 'judul-cocok', 'judul-skp'] as $marker) {
        $position = strpos($html, $marker, $start);

        if ($position !== false && ($end === false || $position < $end)) {
            $end = $position;
        }
    }

    if ($end === false) {
        return '';
    }

    return substr($html, $start, $end - $start);
}

it('renders the hero, the upcoming section and the filter chips', function () {
    Event::factory()->published()->create([
        'title' => 'Seminar Kecerdasan Artifisial',
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(3),
    ]);

    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('Event kampus UMB')
        ->assertSee('Segera berlangsung')
        ->assertSee('Seminar Kecerdasan Artifisial')
        ->assertSee('Gratis')
        ->assertSee('Ber-SKP')
        ->assertSee('Minggu ini')
        ->assertSee('hero-poster');
});

it('uses the documented page title and open graph tags', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertSee('<title>TemuKampus — Event kampus UMB</title>', false)
        ->assertSee('property="og:title"', false)
        ->assertSee('property="og:description"', false);
});

it('hides draft, cancelled and hidden events from every section', function () {
    Event::factory()->published()->create(['title' => 'Acara Tayang']);
    Event::factory()->draft()->create(['title' => 'Acara Draf']);
    Event::factory()->cancelled()->create(['title' => 'Acara Dibatalkan']);
    Event::factory()->hidden()->create(['title' => 'Acara Disembunyikan']);

    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('Acara Tayang')
        ->assertDontSee('Acara Draf')
        ->assertDontSee('Acara Dibatalkan')
        ->assertDontSee('Acara Disembunyikan');
});

it('orders upcoming events by start date and puts full events last', function () {
    $later = Event::factory()->published()->create([
        'title' => 'Acara Nanti',
        'start_at' => now()->addDays(9),
        'end_at' => now()->addDays(9)->addHours(2),
    ]);

    $full = Event::factory()->published()->create([
        'title' => 'Acara Penuh',
        'start_at' => now()->addDays(1),
        'end_at' => now()->addDays(1)->addHours(2),
        'quota' => 1,
    ]);

    $nearest = Event::factory()->published()->create([
        'title' => 'Acara Terdekat',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    Registration::factory()->confirmed()->create(['event_id' => $full->id]);

    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();
    $section = upcomingSection($html);

    $nearestPosition = strpos($section, 'Acara Terdekat');
    $laterPosition = strpos($section, 'Acara Nanti');
    $fullPosition = strpos($section, 'Acara Penuh');

    expect($nearestPosition)->not->toBeFalse()
        ->and($laterPosition)->not->toBeFalse()
        ->and($fullPosition)->not->toBeFalse()
        ->and($nearestPosition)->toBeLessThan($laterPosition)
        ->and($laterPosition)->toBeLessThan($fullPosition);

    expect($section)->toContain('Penuh');
});

it('caps the upcoming section at eight events', function () {
    foreach (range(1, 10) as $index) {
        Event::factory()->published()->create([
            'title' => 'Acara Nomor '.$index,
            'start_at' => now()->addDays($index),
            'end_at' => now()->addDays($index)->addHours(2),
        ]);
    }

    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();
    $section = upcomingSection($html);

    expect(substr_count($section, 'Acara Nomor'))->toBe(8)
        ->and($section)->not->toContain('Acara Nomor 9')
        ->and($section)->not->toContain('Acara Nomor 10');
});

it('never shows "Cocok untuk kamu" to guests', function () {
    Event::factory()->published()->create(['title' => 'Acara Umum']);

    $this->withoutVite();

    $this->get('/')->assertOk()->assertDontSee('Cocok untuk kamu');
});

it('shows eligible events to a UMB participant', function () {
    $program = StudyProgram::factory()->create(['code' => '415']);
    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    Event::factory()->published()->create([
        'title' => 'Acara Untuk Mahasiswa UMB',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
        'audience' => Audience::UmbOnly,
    ]);

    Event::factory()->published()->create([
        'title' => 'Acara Terbuka Publik',
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
        'audience' => Audience::Public,
    ]);

    $this->withoutVite();

    $this->actingAs($participant)
        ->get('/')
        ->assertOk()
        ->assertSee('Cocok untuk kamu')
        ->assertSee('Acara Untuk Mahasiswa UMB');
});

it('never shows "Cocok untuk kamu" to external accounts', function () {
    $external = User::factory()->external()->create();

    Event::factory()->published()->create([
        'title' => 'Acara Publik',
        'audience' => Audience::Public,
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->withoutVite();

    $this->actingAs($external)
        ->get('/')
        ->assertOk()
        ->assertDontSee('Cocok untuk kamu');
});

it('leaves out events the participant already registered for', function () {
    $program = StudyProgram::factory()->create(['code' => '418']);
    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    $registered = Event::factory()->published()->create([
        'title' => 'Sudah Saya Daftari',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    Registration::factory()->pending()->create([
        'event_id' => $registered->id,
        'user_id' => $participant->id,
    ]);

    Event::factory()->published()->create([
        'title' => 'Belum Saya Daftari',
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);

    $this->withoutVite();

    $html = $this->actingAs($participant)->get('/')->assertOk()->getContent();
    $forYou = substr($html, (int) strpos($html, 'Cocok untuk kamu'));

    expect($html)->toContain('Cocok untuk kamu')
        ->and($forYou)->toContain('Belum Saya Daftari')
        ->and($forYou)->not->toContain('Sudah Saya Daftari');
});

it('keeps the query count bounded on a cold cache', function () {
    foreach (range(1, 6) as $index) {
        Event::factory()->published()->create([
            'start_at' => now()->addDays($index),
            'end_at' => now()->addDays($index)->addHours(2),
            'skp_points' => $index % 2 === 0 ? 2 : null,
        ]);
    }

    $this->withoutVite();

    $selects = 0;

    DB::listen(function ($query) use (&$selects): void {
        if (str_starts_with(strtolower($query->sql), 'select')) {
            $selects++;
        }
    });

    $this->get('/')->assertOk();

    // 10 query section (hero, upcoming, skp, kategori, terbaru, chips, organisasi)
    // + 3 hitungan agregat untuk strip angka di hero.
    expect($selects)->toBeLessThanOrEqual(14);
});

it('serves the public sections from cache for sixty seconds', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Acara Pertama',
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->get('/')->assertOk()->assertSee('Acara Pertama');

    Event::factory()->published()->create([
        'title' => 'Acara Baru Setelah Cache',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $this->get('/')->assertOk()->assertDontSee('Acara Baru Setelah Cache');

    Cache::flush();

    $this->get('/')->assertOk()->assertSee('Acara Baru Setelah Cache');
});

it('offers a different empty-state action for guests and members', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('Belum ada acara mendatang')
        ->assertSee('Daftar sebagai penyelenggara');

    $this->actingAs(User::factory()->umb()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Ajukan jadi penyelenggara');
});

it('renders real uploaded poster in hero and geometric fallback when poster is null', function () {
    Storage::fake('public');

    $eventWithPoster = Event::factory()->published()->create([
        'title' => 'Seminar Desain Interaksi',
        'poster_path' => 'posters/seminar-desain.webp',
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(3),
    ]);

    $eventWithoutPoster = Event::factory()->published()->create([
        'title' => 'Diskusi Rutin Ormawa',
        'poster_path' => null,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();
    $hero = heroSection($html);

    expect($hero)->toContain('Seminar Desain Interaksi')
        ->and($hero)->toContain('posters/seminar-desain.webp')
        ->and($hero)->toContain('Diskusi Rutin Ormawa')
        // Poster fallback memakai komposisi geometris (referensi V1.1), bukan inisial organisasi.
        ->and($hero)->toContain('signal-500');
});

it('prefers events with posters in hero up to three slots', function () {
    // Event terdekat tapi tanpa poster
    Event::factory()->published()->create([
        'title' => 'Acara Dekat Tanpa Poster',
        'poster_path' => null,
        'start_at' => now()->addDays(1),
        'end_at' => now()->addDays(1)->addHours(2),
    ]);

    // Tiga acara dengan poster
    Event::factory()->published()->create([
        'title' => 'Poster A',
        'poster_path' => 'posters/a.webp',
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);
    Event::factory()->published()->create([
        'title' => 'Poster B',
        'poster_path' => 'posters/b.webp',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);
    Event::factory()->published()->create([
        'title' => 'Poster C',
        'poster_path' => 'posters/c.webp',
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);

    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();
    $hero = heroSection($html);

    expect($hero)->toContain('Poster A')
        ->and($hero)->toContain('Poster B')
        ->and($hero)->toContain('Poster C')
        ->and($hero)->not->toContain('Acara Dekat Tanpa Poster');
});

it('renders desktop hero empty state when zero events exist', function () {
    $this->withoutVite();

    // Tamu (guest)
    $guestHtml = $this->get('/')->assertOk()->getContent();
    $guestHero = heroSection($guestHtml);

    expect($guestHero)->toContain('Belum ada acara')
        ->and($guestHero)->toContain('Daftar sebagai penyelenggara')
        ->and($guestHero)->toContain(url('/register'));

    // Pengguna terautentikasi
    $user = User::factory()->umb()->create();
    $authHtml = $this->actingAs($user)->get('/')->assertOk()->getContent();
    $authHero = heroSection($authHtml);

    expect($authHero)->toContain('Belum ada acara')
        ->and($authHero)->toContain('Ajukan jadi penyelenggara')
        ->and($authHero)->toContain(url('/ajukan-penyelenggara'));
});

it('computes top three categories in chips based only on active events', function () {
    $catWeb = Category::factory()->create(['name' => 'Kategori Web']);
    $catAi = Category::factory()->create(['name' => 'Kategori AI']);
    $catMobile = Category::factory()->create(['name' => 'Kategori Mobile']);
    $catOld = Category::factory()->create(['name' => 'Kategori Lama']);

    // 3 active events untuk AI
    Event::factory()->count(3)->published()->create([
        'category_id' => $catAi->id,
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    // 2 active events untuk Mobile
    Event::factory()->count(2)->published()->create([
        'category_id' => $catMobile->id,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    // 1 active event untuk Web
    Event::factory()->published()->create([
        'category_id' => $catWeb->id,
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);

    // 10 event yang sudah selesai (arsip) untuk Kategori Lama
    Event::factory()->count(10)->published()->create([
        'category_id' => $catOld->id,
        'start_at' => now()->subDays(10),
        'end_at' => now()->subDays(10)->addHours(2),
    ]);

    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('Kategori AI')
        ->assertSee('Kategori Mobile')
        ->assertSee('Kategori Web')
        ->assertDontSee('Kategori Lama');
});

it('filters and caps the ber-skp section at eight events with positive skp points', function () {
    Event::factory()->published()->create([
        'title' => 'Acara Tanpa SKP Null',
        'skp_points' => null,
        'start_at' => now()->addDays(1),
        'end_at' => now()->addDays(1)->addHours(2),
    ]);

    Event::factory()->published()->create([
        'title' => 'Acara Tanpa SKP Nol',
        'skp_points' => 0,
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    foreach (range(1, 10) as $i) {
        Event::factory()->published()->create([
            'title' => 'Event SKP '.$i,
            'skp_points' => 2,
            'start_at' => now()->addDays($i),
            'end_at' => now()->addDays($i)->addHours(2),
        ]);
    }

    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();
    $skp = skpSection($html);

    expect($skp)->not->toContain('Acara Tanpa SKP Null')
        ->and($skp)->not->toContain('Acara Tanpa SKP Nol')
        ->and(substr_count($skp, 'Event SKP'))->toBe(8)
        ->and($skp)->toContain('Event SKP 1')
        ->and($skp)->not->toContain('Event SKP 9')
        ->and($skp)->not->toContain('Event SKP 10');
});

it('hides "Cocok untuk kamu" section when user has no study_program_id or when there are no eligible events', function () {
    $userWithoutProdi = User::factory()->umb()->create(['study_program_id' => null]);

    Event::factory()->published()->create([
        'title' => 'Event Terbuka',
        'audience' => Audience::Public,
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->withoutVite();

    $this->actingAs($userWithoutProdi)
        ->get('/')
        ->assertOk()
        ->assertDontSee('Cocok untuk kamu');
});

it('does not cache "Cocok untuk kamu" while caching public sections', function () {
    $this->withoutVite();

    $program = StudyProgram::factory()->create(['code' => '415']);
    $participant = User::factory()->umb()->create(['study_program_id' => $program->id]);

    // 1. Kunjungan pertama user (publik versi auth di-cache 60 dtk)
    $this->actingAs($participant)->get('/')->assertOk();

    // 2. Acara baru dibuat setelah cache publik terisi
    Event::factory()->published()->create([
        'title' => 'Acara Segar Khusus Mahasiswa UMB',
        'audience' => Audience::UmbOnly,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    // 3. User login membuka beranda kembali:
    // Bagian publik tetap memakai cache (tidak memuat acara baru di Segera Berlangsung),
    // tetapi "Cocok untuk kamu" langsung menampilkan acara baru tanpa terhalang cache!
    $html = $this->actingAs($participant)->get('/')->assertOk()->getContent();
    $upcoming = upcomingSection($html);
    $forYouIndex = strpos($html, 'Cocok untuk kamu');

    expect($forYouIndex)->not->toBeFalse();
    $forYou = substr($html, $forYouIndex);

    expect($forYou)->toContain('Acara Segar Khusus Mahasiswa UMB')
        ->and($upcoming)->not->toContain('Acara Segar Khusus Mahasiswa UMB');
});

it('serves warm cache with zero database queries for guests', function () {
    Event::factory()->count(4)->published()->create([
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
        'skp_points' => 2,
    ]);

    $this->withoutVite();

    // Hangatkan cache
    $this->get('/')->assertOk();

    $queries = 0;
    DB::listen(function ($query) use (&$queries): void {
        $queries++;
    });

    // Request kedua harus sepenuhnya dilayani dari cache tanpa query database sama sekali
    $this->get('/')->assertOk();

    expect($queries)->toBe(0);
});
