<?php

use App\Models\Event;

/*
 * Interaksi global (docs/04-DESIGN.md §8): splash sekali per sesi, navbar yang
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

it('bootstraps the has-js flag and the splash session flag before paint', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee("document.documentElement.classList.add('has-js')", false)
        ->assertSee("sessionStorage.getItem('tk_splash')", false);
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
