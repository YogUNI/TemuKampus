<?php

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Integrasi panel superadmin (web) dengan API v1 (aplikasi mobile).
 *
 * Aksi moderator di website harus langsung berlaku di aplikasi karena keduanya
 * membaca tabel yang sama — bukan dua sistem yang disinkronkan. Tes ini
 * menjalankan aksi lewat rute web superadmin, lalu memeriksa hasilnya dari
 * endpoint yang dipakai aplikasi.
 */
beforeEach(function () {
    $this->superadmin = User::factory()->superadmin()->create([
        'email_verified_at' => now(),
    ]);

    $this->org = Organization::factory()->create();

    $this->event = Event::factory()->published()->create([
        'organization_id' => $this->org->id,
        'status' => EventStatus::Published,
        'title' => 'Acara Uji Integrasi',
        'slug' => 'acara-uji-integrasi',
    ]);

    $this->peserta = User::factory()->umb()->create([
        'email_verified_at' => now(),
        'nim' => '41521000099',
        'password' => bcrypt('rahasia123'),
    ]);
});

it('menangguhkan akun lewat panel web langsung memblokir login aplikasi', function () {
    // Masih bisa login sebelum ditangguhkan.
    $this->postJson('/api/v1/auth/login', [
        'login' => '41521000099',
        'password' => 'rahasia123',
        'device_name' => 'uji',
    ])->assertOk();

    $this->actingAs($this->superadmin)
        ->post(route('admin.users.suspend', $this->peserta), [
            'reason' => 'Melanggar ketentuan komunitas.',
        ])
        ->assertRedirect();

    $response = $this->postJson('/api/v1/auth/login', [
        'login' => '41521000099',
        'password' => 'rahasia123',
        'device_name' => 'uji',
    ]);

    $response->assertStatus(403);
});

it('menyembunyikan acara lewat panel web menghilangkannya dari katalog aplikasi', function () {
    $this->getJson('/api/v1/events?search=Uji Integrasi')
        ->assertOk()
        ->assertJsonPath('data.0.slug', 'acara-uji-integrasi');

    $this->actingAs($this->superadmin)
        ->post(route('admin.events.hide', $this->event), [
            'reason' => 'Poster tidak sesuai ketentuan.',
        ])
        ->assertRedirect();

    $this->getJson('/api/v1/events?search=Uji Integrasi')
        ->assertOk()
        ->assertJsonCount(0, 'data');
});

it('mengaktifkan kembali acara membuatnya muncul lagi di aplikasi', function () {
    $this->actingAs($this->superadmin)
        ->post(route('admin.events.hide', $this->event), ['reason' => 'Uji moderasi.']);

    $this->getJson('/api/v1/events?search=Uji Integrasi')->assertJsonCount(0, 'data');

    $this->actingAs($this->superadmin)
        ->post(route('admin.events.unhide', $this->event));

    $this->getJson('/api/v1/events?search=Uji Integrasi')
        ->assertJsonPath('data.0.slug', 'acara-uji-integrasi');
});

it('menangguhkan organisasi menyembunyikan acaranya dari aplikasi', function () {
    $this->getJson('/api/v1/events?search=Uji Integrasi')->assertJsonCount(1, 'data');

    $this->actingAs($this->superadmin)
        ->post(route('admin.organizations.suspend', $this->org), [
            'reason' => 'Organisasi tidak aktif.',
        ])
        ->assertRedirect();

    $this->getJson('/api/v1/events?search=Uji Integrasi')->assertJsonCount(0, 'data');
});
