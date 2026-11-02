<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;

/*
 * Interaksi global (docs/04-DESIGN.md §8): splash setiap beranda dibuka, navbar yang
 * memendek saat digulir, kursor kustom, dan reveal saat digulir. Perilaku
 * animasinya diuji di browser; di sini yang dijaga adalah markup dan
 * kondisinya supaya tidak bocor ke halaman lain.
 */

it('renders the splash screen only on the homepage', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('data-splash', false)
        ->assertSee('splash__panel--top', false)
        ->assertSee('splash__panel--bottom', false)
        ->assertSee('splash__wordmark', false);

    $this->get('/acara')
        ->assertOk()
        ->assertDontSee('data-splash', false);
});

it('bootstraps the has-js flag before paint without gating the splash by session', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee("document.documentElement.classList.add('has-js')", false)
        // Splash tampil setiap beranda dibuka, jadi tidak boleh ada penanda sesi
        // yang menyembunyikannya saat pengunjung kembali dari halaman lain.
        ->assertDontSee("sessionStorage.getItem('tk_splash')", false);
});

it('marks the header as a scroll-aware element on every page', function () {
    $this->withoutVite();

    foreach (['/', '/acara', '/organisasi'] as $path) {
        $this->get($path)
            ->assertOk()
            ->assertSee('data-site-header', false)
            ->assertSee('site-header', false);
    }
});

it('reveals homepage sections with staggered delays', function () {
    $this->withoutVite();

    Event::factory()->published()->count(2)->create([
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('data-reveal="0"')
        ->toContain('data-reveal="120"')
        ->toContain('data-reveal="60"')
        ->toContain('perforation');
});

it('never ships the splash markup on deep links shared from WhatsApp', function () {
    $this->withoutVite();

    $event = Event::factory()->published()->create([
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    $this->get('/e/'.$event->slug)
        ->assertOk()
        ->assertDontSee('data-splash', false);
});

it('shows live counts in the hero stats strip', function () {
    $this->withoutVite();

    $organization = Organization::factory()->create(['name' => 'BEM Fakultas Ilmu Komputer']);

    $event = Event::factory()->published()->create([
        'organization_id' => $organization->id,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    // Draf tidak dihitung sebagai acara yang bisa didaftar.
    Event::factory()->create([
        'organization_id' => $organization->id,
        'status' => EventStatus::Draft,
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);

    Registration::factory()->count(3)->create(['event_id' => $event->id]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('acara bisa didaftar')
        ->toContain('organisasi aktif')
        ->toContain('pendaftaran tercatat')
        ->toContain('data-count-to="1"')
        ->toContain('data-count-to="3"');
});

it('scrolls active organization names in a marquee', function () {
    $this->withoutVite();

    Organization::factory()->create(['name' => 'Himpunan Mahasiswa Sistem Informasi']);
    Organization::factory()->suspended()->create(['name' => 'Organisasi Ditangguhkan']);

    $html = $this->get('/')->assertOk()->getContent();

    // Nama digandakan agar gulirannya menyambung mulus.
    expect(substr_count($html, 'Himpunan Mahasiswa Sistem Informasi'))->toBe(2)
        ->and($html)->toContain('marquee__track')
        ->and($html)->not->toContain('Organisasi Ditangguhkan');
});
