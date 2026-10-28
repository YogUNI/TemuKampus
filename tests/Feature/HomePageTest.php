<?php

use App\Enums\Audience;
use App\Models\Event;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| F-15 Beranda
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Cache::flush();
});

/**
 * Ambil hanya potongan HTML section "Segera berlangsung" agar assertion tidak
 * ikut menghitung kartu di hero dan section lain.
 */
function upcomingSection(string $html): string
{
    $start = strpos($html, 'judul-segera');
    $end = strpos($html, 'judul-skp');

    if ($start === false || $end === false) {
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

    expect($selects)->toBeLessThanOrEqual(8);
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
