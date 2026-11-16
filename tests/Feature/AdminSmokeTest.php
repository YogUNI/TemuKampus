<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Smoke test seluruh panel superadmin.
 *
 * Tujuan: setiap halaman GET di bawah /admin harus terbuka (200) dengan data
 * nyata di database — bukan hanya "controller-nya ada". Ini menangkap error
 * view/routing yang lolos dari tes unit per-fitur (mis. relasi yang lupa
 * di-eager-load, komponen Blade yang hilang, atau variabel view yang tidak
 * dikirim).
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create([
        'email_verified_at' => now(),
    ]);

    // Data secukupnya supaya setiap halaman punya baris untuk dirender.
    $org = Organization::factory()->create();

    $event = Event::factory()->published()->create([
        'organization_id' => $org->id,
        'status' => EventStatus::Published,
    ]);

    Registration::factory()->pending()->create([
        'event_id' => $event->id,
        'user_id' => User::factory()->umb()->create(['email_verified_at' => now()])->id,
    ]);
});

it('membuka setiap halaman panel superadmin tanpa error', function (string $routeName) {
    $this->withoutVite();

    $response = $this->actingAs($this->superadmin)->get(route($routeName));

    $response->assertOk();
})->with([
    'dashboard' => 'admin.dashboard',
    'pengajuan penyelenggara' => 'admin.applications.index',
    'moderasi acara' => 'admin.events.index',
    'manajemen pengguna' => 'admin.users.index',
    'moderasi organisasi' => 'admin.organizations.index',
    'master fakultas' => 'admin.master.faculties.index',
    'master prodi' => 'admin.master.study-programs.index',
    'master kategori' => 'admin.master.categories.index',
    'log moderasi' => 'admin.logs.index',
]);

it('dashboard superadmin menampilkan data yang konsisten dengan database', function () {
    // Akun dengan kode prodi tak dikenal harus muncul di panel "prodi tak dikenal".
    $aneh = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'nim' => '99921000001',
        'name' => 'Peserta Nim Aneh',
    ]);

    $this->withoutVite();

    $response = $this->actingAs($this->superadmin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('Pengajuan terbaru')
        ->assertSee('Aktivitas terbaru')
        ->assertSee($aneh->nim);
});

it('ekspor log moderasi mengembalikan berkas unduhan', function () {
    $response = $this->actingAs($this->superadmin)->get(route('admin.logs.export'));

    $response->assertOk();
    expect($response->headers->get('content-disposition'))->toContain('attachment');
});

it('pengguna biasa tidak bisa membuka panel superadmin', function () {
    $biasa = User::factory()->umb()->create(['email_verified_at' => now()]);

    $this->actingAs($biasa)->get(route('admin.dashboard'))->assertForbidden();
});
