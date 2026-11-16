<?php

use App\Enums\OrganizationType;
use App\Models\Event;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * Direktori organisasi di API harus menghasilkan daftar yang sama dengan
 * halaman /organisasi di web: hanya organisasi aktif, pengelompokan chip yang
 * sama, dan organisasi suspended tidak bisa dibuka lewat detail.
 */
beforeEach(function () {
    $this->bem = Organization::factory()->ofType(OrganizationType::BemFakultas)->create([
        'name' => 'BEM FASILKOM',
        'slug' => 'bem-fasilkom',
    ]);

    $this->hima = Organization::factory()->ofType(OrganizationType::Hima)->create([
        'name' => 'HIMA Teknik Informatika',
        'slug' => 'hima-ti',
    ]);

    $this->ukm = Organization::factory()->ofType(OrganizationType::Ukm)->create([
        'name' => 'UKM Musik',
        'slug' => 'ukm-musik',
    ]);

    $this->suspended = Organization::factory()->suspended()->create([
        'name' => 'Organisasi Ditangguhkan',
        'slug' => 'organisasi-suspended',
    ]);
});

it('mengembalikan hanya organisasi aktif beserta hitungan per kelompok', function () {
    $response = $this->getJson('/api/v1/organizations');

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('meta.counts.semua', 3)
        ->assertJsonPath('meta.counts.hima', 1)
        ->assertJsonPath('meta.counts.ukm', 1)
        ->assertJsonPath('meta.counts.bem-dpm', 1);

    $names = collect($response->json('data'))->pluck('name');

    expect($names)->not->toContain('Organisasi Ditangguhkan')
        ->and($names)->toContain('HIMA Teknik Informatika');
});

it('memfilter berdasarkan kelompok jenis organisasi', function () {
    $response = $this->getJson('/api/v1/organizations?tipe=ukm');

    $response->assertOk();

    expect(collect($response->json('data'))->pluck('slug')->all())->toBe(['ukm-musik']);
});

it('mencari organisasi berdasarkan nama', function () {
    $response = $this->getJson('/api/v1/organizations?q=musik');

    expect(collect($response->json('data'))->pluck('slug')->all())->toBe(['ukm-musik']);
});

it('mengabaikan kelompok jenis yang tidak dikenal', function () {
    $response = $this->getJson('/api/v1/organizations?tipe=tidak-ada');

    $response->assertOk()
        ->assertJsonPath('meta.active_group', '');

    expect($response->json('data'))->toHaveCount(3);
});

it('menghitung acara mendatang per organisasi', function () {
    $user = User::factory()->umb()->create(['email_verified_at' => now()]);

    Event::factory()->published()->create([
        'organization_id' => $this->hima->id,
        'created_by' => $user->id,
        'start_at' => now()->addWeek(),
        'end_at' => now()->addWeek()->addHours(2),
    ]);

    $response = $this->getJson('/api/v1/organizations?q=hima');

    expect($response->json('data.0.upcoming_events_count'))->toBe(1);
});

it('menampilkan detail organisasi beserta acara mendatang dan arsip', function () {
    $user = User::factory()->umb()->create(['email_verified_at' => now()]);

    Event::factory()->published()->create([
        'organization_id' => $this->bem->id,
        'created_by' => $user->id,
        'title' => 'Seminar Mendatang',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    Event::factory()->published()->create([
        'organization_id' => $this->bem->id,
        'created_by' => $user->id,
        'title' => 'Seminar Lampau',
        'start_at' => now()->subDays(10),
        'end_at' => now()->subDays(10)->addHours(2),
    ]);

    $response = $this->getJson('/api/v1/organizations/bem-fasilkom');

    $response->assertOk()
        ->assertJsonPath('data.organization.slug', 'bem-fasilkom')
        ->assertJsonPath('data.organization.type_label', 'BEM Fakultas');

    expect(collect($response->json('data.upcoming_events'))->pluck('title')->all())
        ->toContain('Seminar Mendatang')
        ->and(collect($response->json('data.past_events'))->pluck('title')->all())
        ->toContain('Seminar Lampau');
});

it('organisasi yang ditangguhkan tidak bisa dibuka', function () {
    $this->getJson('/api/v1/organizations/organisasi-suspended')
        ->assertNotFound()
        ->assertJsonPath('success', false);
});

it('slug yang tidak ada mengembalikan 404', function () {
    $this->getJson('/api/v1/organizations/tidak-ada-sama-sekali')->assertNotFound();
});
