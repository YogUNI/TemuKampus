<?php

use Illuminate\Support\Facades\Route;

/*
| Halaman galat (docs/12 V6.3). Tampilannya berdiri sendiri: tidak memakai
| layouts.app, tidak memuat Livewire, dan tidak membocorkan detail exception.
*/

beforeEach(function () {
    $this->withoutVite();
});

it('renders the custom 404 page for an unknown url', function () {
    $response = $this->get('/halaman-yang-tidak-ada');

    $response->assertNotFound()
        ->assertSee('Kode galat')
        ->assertSee('404')
        ->assertSee('Halaman ini tidak ketemu.')
        ->assertSee('Tiket tidak valid')
        ->assertSee('Cari acara')
        ->assertSee('Ke beranda');
});

it('renders the custom 404 page for a missing event slug', function () {
    $this->get('/e/acara-yang-tidak-ada')
        ->assertNotFound()
        ->assertSee('Halaman ini tidak ketemu.');
});

it('renders the custom 500 page when debug is off', function () {
    config(['app.debug' => false]);

    Route::get('/uji-galat-500', function () {
        throw new RuntimeException('pesan-rahasia-yang-tidak-boleh-tampil');
    });

    $response = $this->get('/uji-galat-500');

    $response->assertStatus(500)
        ->assertSee('Ada yang rusak di sisi kami.')
        ->assertSee('Server bermasalah')
        ->assertSee('Muat ulang')
        ->assertDontSee('pesan-rahasia-yang-tidak-boleh-tampil')
        ->assertDontSee('RuntimeException');
});

it('renders the matching page for other http error codes', function (int $status, string $heading) {
    Route::get('/uji-galat-'.$status, fn () => abort($status));

    $this->get('/uji-galat-'.$status)
        ->assertStatus($status)
        ->assertSee($heading);
})->with([
    [403, 'Kamu tidak punya akses ke halaman ini.'],
    [429, 'Terlalu banyak percobaan.'],
    [503, 'Sedang dalam perawatan.'],
]);

it('ships a 419 page for expired sessions', function () {
    $this->view('errors.419')
        ->assertSee('Sesi kamu sudah kedaluwarsa.')
        ->assertSee('Sesi habis');
});

it('keeps error pages self contained and out of search results', function () {
    $html = $this->get('/halaman-yang-tidak-ada')->assertNotFound()->getContent();

    expect($html)
        ->toContain('<meta name="robots" content="noindex">')
        ->not->toContain('data-splash')
        ->not->toContain('livewire.js')
        ->not->toContain('data-site-header');
});

it('offers a way out from every error page', function () {
    $html = $this->get('/halaman-yang-tidak-ada')->assertNotFound()->getContent();

    expect($html)
        ->toContain(url('/acara'))
        ->toContain(url('/tiket'))
        ->toContain(url('/bantuan'));
});
