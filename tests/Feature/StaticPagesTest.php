<?php

use Illuminate\Support\Facades\Route;

/*
| Halaman informasi publik (docs/12 V6.1 & V6.2). Semua tautan di footer
| mengarah ke sini, jadi setiap halaman harus bisa dibuka tanpa masuk.
*/

it('renders every public information page for guests', function (string $route, string $heading) {
    $this->withoutVite();

    $this->get(route($route))
        ->assertOk()
        ->assertSee($heading);
})->with([
    ['pages.help', 'Ada yang bisa dibantu?'],
    ['pages.privacy', 'Kebijakan privasi'],
    ['pages.terms', 'Ketentuan layanan'],
    ['pages.about', 'Event kampus, satu tempat.'],
    ['pages.organizer-guide', 'Panduan penyelenggara'],
]);

it('keeps every footer link resolvable', function () {
    $this->withoutVite();

    $html = $this->get('/')->assertOk()->getContent();

    preg_match_all('/<a href="([^"]+)"[^>]*>(?:Tentang|Panduan panitia|Bantuan|Privasi|Syarat penggunaan)<\/a>/u', $html, $matches);

    expect($matches[1])->toHaveCount(5);

    foreach ($matches[1] as $href) {
        $this->get($href)->assertOk();
    }
});

it('answers help questions without javascript and links every anchor in the table of contents', function (string $route) {
    $this->withoutVite();

    $html = $this->get(route($route))->assertOk()->getContent();

    // Daftar isi memakai anchor #id, dan id itu harus benar-benar ada di halaman.
    preg_match_all('/href="#([a-z-]+)"/', $html, $anchors);

    expect($anchors[1])->not->toBeEmpty();

    foreach (array_unique($anchors[1]) as $id) {
        expect($html)->toContain('id="'.$id.'"');
    }
})->with([
    ['pages.privacy'],
    ['pages.terms'],
    ['pages.organizer-guide'],
]);

it('renders the FAQ as native details elements so the accordion works without javascript', function () {
    $this->withoutVite();

    $html = $this->get(route('pages.help'))->assertOk()->getContent();

    expect(substr_count($html, '<details'))->toBeGreaterThanOrEqual(15)
        ->and($html)->toContain('Kenapa pendaftaranku belum terkonfirmasi?');
});

it('filters help answers by keyword', function () {
    $this->withoutVite();

    $this->get(route('pages.help', ['q' => 'bukti bayar']))
        ->assertOk()
        ->assertSee('Hasil untuk')
        ->assertSee('Bukti bayar saya diminta revisi')
        ->assertDontSee('Lupa password, bagaimana?');
});

it('filters help answers by category', function () {
    $this->withoutVite();

    $this->get(route('pages.help', ['kategori' => 'panitia']))
        ->assertOk()
        ->assertSee('Bagaimana cara jadi panitia penyelenggara?')
        ->assertDontSee('Kenapa pendaftaranku belum terkonfirmasi?');
});

it('ignores an unknown help category instead of failing', function () {
    $this->withoutVite();

    $this->get(route('pages.help', ['kategori' => 'tidak-ada']))
        ->assertOk()
        ->assertSee('Pertanyaan yang sering muncul');
});

it('shows an empty state when no help answer matches', function () {
    $this->withoutVite();

    $this->get(route('pages.help', ['q' => 'zzzqqq']))
        ->assertOk()
        ->assertSee('Belum ada yang cocok');
});

it('reads the proof retention window from config on the privacy page', function () {
    $this->withoutVite();

    config(['temukampus.proof_retention_days' => 45]);

    $this->get(route('pages.privacy'))
        ->assertOk()
        ->assertSee('45 hari');
});

it('exposes the support address from config, not from a hard-coded view', function () {
    $this->withoutVite();

    config(['temukampus.support_email' => 'bantuan@kampus.test']);

    $this->get(route('pages.help'))
        ->assertOk()
        ->assertSee('bantuan@kampus.test');
});

it('registers the information pages as named public routes', function () {
    foreach (['pages.help', 'pages.privacy', 'pages.terms', 'pages.about', 'pages.organizer-guide'] as $name) {
        expect(Route::has($name))->toBeTrue();
    }
});
