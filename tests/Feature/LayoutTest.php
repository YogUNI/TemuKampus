<?php

use App\Enums\Role;
use App\Models\Event;
use App\Models\User;

/*
|--------------------------------------------------------------------------
| Layout publik (layouts/app)
|--------------------------------------------------------------------------
*/

it('renders the public layout for guests', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee('TemuKampus')
        ->assertSee('Lewati ke konten')
        ->assertSee('Segera berlangsung')
        ->assertSee('Masuk')
        ->assertSee('Daftar')
        ->assertSee('Privasi')
        ->assertSee('Syarat penggunaan')
        // tab bar hanya untuk pengguna login
        ->assertDontSee('aria-label="Navigasi cepat"', false);
});

it('lists real upcoming events on the home page', function () {
    $this->withoutVite();

    $event = Event::factory()->published()->create([
        'title' => 'Seminar Kecerdasan Artifisial',
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Seminar Kecerdasan Artifisial')
        ->assertSee($event->organization->name)
        ->assertDontSee('Belum ada acara mendatang');
});

it('shows an empty state when nothing is upcoming', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'start_at' => now()->subDays(3),
        'end_at' => now()->subDays(3)->addHours(2),
    ]);

    $this->get('/')
        ->assertOk()
        ->assertSee('Belum ada acara mendatang')
        ->assertSee('Daftar sebagai penyelenggara');
});

it('shows the account menu and the mobile tab bar once signed in', function () {
    $this->withoutVite();

    $user = User::factory()->umb()->create(['name' => 'Raka Pratama']);

    $this->actingAs($user)
        ->get('/')
        ->assertOk()
        ->assertSee('Raka Pratama')
        ->assertSee('Tiket saya')
        ->assertSee('Profil')
        ->assertSee('Keluar')
        ->assertSee('aria-label="Navigasi cepat"', false)
        ->assertSee('Tiket')
        ->assertSee('Akun')
        ->assertDontSee('>Masuk</a>', false);
});

it('marks the active navigation item with aria-current', function () {
    $this->withoutVite();

    $this->get('/acara')
        ->assertOk()
        ->assertSee('aria-current="page"', false);
});

it('renders session flash messages as toasts', function () {
    $this->withoutVite();

    $this->withSession(['success' => 'Event berhasil dipublikasikan.'])
        ->get('/')
        ->assertOk()
        ->assertSee('Event berhasil dipublikasikan.')
        ->assertSee('role="status"', false);
});

/*
|--------------------------------------------------------------------------
| Layout panel & autentikasi
|--------------------------------------------------------------------------
*/

it('renders the panel layout with organiser navigation', function () {
    $this->withoutVite();

    $organiser = User::factory()->admin()->create(['name' => 'Panitia HIMA TI']);

    $this->actingAs($organiser);

    $html = view('dev.panel-preview')->render();

    expect($html)
        ->toContain('Acara saya')
        ->toContain('Buat acara')
        ->toContain('Verifikasi pembayaran')
        ->toContain('Panitia HIMA TI')
        ->toContain('aria-label="Navigasi panel"')
        ->toContain('aria-controls="panel-drawer"')
        ->not->toContain('Moderasi acara');
});

it('renders superadmin navigation inside the panel layout', function () {
    $this->withoutVite();

    $superadmin = User::factory()->superadmin()->create();

    $this->actingAs($superadmin);

    $html = view('dev.panel-preview')->render();

    expect($html)
        ->toContain('Moderasi acara')
        ->toContain('Pengajuan penyelenggara')
        ->toContain('Log moderasi')
        ->toContain('Superadmin')
        ->not->toContain('Buat acara');
});

it('renders the split authentication layout', function () {
    $this->withoutVite();

    $html = view('dev.auth-preview')->render();

    expect($html)
        ->toContain('Masuk ke TemuKampus')
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->toContain('Lupa kata sandi?')
        ->toContain('Satu akun untuk semua event kampus.');
});

/*
|--------------------------------------------------------------------------
| Halaman internal
|--------------------------------------------------------------------------
*/

it('keeps the dev previews out of every non-local environment', function () {
    $this->get('/_dev/layout')->assertNotFound();
    $this->get('/_dev/layout/panel')->assertNotFound();
    $this->get('/_dev/layout/auth')->assertNotFound();
});

it('never exposes the panel navigation to a participant', function () {
    $this->withoutVite();

    $participant = User::factory()->umb()->create();

    expect($participant->role)->toBe(Role::User);

    $this->actingAs($participant)
        ->get('/')
        ->assertOk()
        ->assertDontSee('Dashboard admin')
        ->assertDontSee('Panel panitia');
});
