<?php

use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;

it('lists active organizations with their upcoming event count', function () {
    $this->withoutVite();

    $active = Organization::factory()->create(['name' => 'Himpunan Mahasiswa Teknik Informatika']);
    Event::factory()->published()->count(2)->create([
        'organization_id' => $active->id,
        'start_at' => now()->addDays(5),
        'end_at' => now()->addDays(5)->addHours(2),
    ]);

    $idle = Organization::factory()->create(['name' => 'Unit Kegiatan Mahasiswa Fotografi', 'status' => OrganizationStatus::Active]);

    $this->get('/organisasi')
        ->assertOk()
        ->assertSee('Organisasi kampus')
        ->assertSee($active->name)
        ->assertSee($idle->name)
        ->assertSee('2 acara mendatang')
        ->assertSee('Belum ada acara mendatang')
        ->assertSee(url('/o/'.$active->slug), false);
});

it('hides suspended organizations from the directory', function () {
    $this->withoutVite();

    $suspended = Organization::factory()->suspended()->create([
        'name' => 'Organisasi Ditangguhkan',
    ]);

    $this->get('/organisasi')
        ->assertOk()
        ->assertDontSee($suspended->name);
});

it('only counts published upcoming events as upcoming', function () {
    $this->withoutVite();

    $organization = Organization::factory()->create(['status' => OrganizationStatus::Active]);

    Event::factory()->create([
        'organization_id' => $organization->id,
        'status' => EventStatus::Draft,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $this->get('/organisasi')
        ->assertOk()
        ->assertSee('Belum ada acara mendatang');
});

it('links to the directory from the main navigation', function () {
    $this->withoutVite();

    $this->get('/')
        ->assertOk()
        ->assertSee(url('/organisasi'), false)
        ->assertSee('Organisasi');
});

it('filters organisations by type group and keeps the live group counts', function () {
    $this->withoutVite();

    Organization::factory()->create(['name' => 'HIMA Teknik', 'type' => OrganizationType::Hima]);
    Organization::factory()->create(['name' => 'UKM Teater', 'type' => OrganizationType::Ukm]);
    Organization::factory()->create(['name' => 'BEM Fakultas', 'type' => OrganizationType::BemFakultas]);

    $this->get('/organisasi')
        ->assertOk()
        ->assertSee('BEM dan DPM')
        ->assertSee('Himpunan')
        ->assertSee('UKM');

    $this->get('/organisasi?tipe=hima')
        ->assertOk()
        ->assertSee('HIMA Teknik')
        ->assertDontSee('UKM Teater')
        ->assertDontSee('BEM Fakultas');

    $this->get('/organisasi?tipe=bem-dpm')
        ->assertOk()
        ->assertSee('BEM Fakultas')
        ->assertDontSee('HIMA Teknik');
});

it('searches organisations by name', function () {
    $this->withoutVite();

    Organization::factory()->create(['name' => 'Himpunan Mahasiswa Teknik Informatika']);
    Organization::factory()->create(['name' => 'UKM Futsal']);

    $this->get('/organisasi?q=futsal')
        ->assertOk()
        ->assertSee('UKM Futsal')
        ->assertDontSee('Himpunan Mahasiswa Teknik Informatika')
        ->assertSee('1 organisasi ditemukan');
});

it('filters organisations by faculty', function () {
    $this->withoutVite();

    $faculty = Faculty::factory()->create();

    Organization::factory()->create(['name' => 'Dari Fakultas Itu', 'faculty_id' => $faculty->id]);
    Organization::factory()->create(['name' => 'Dari Fakultas Lain', 'faculty_id' => null]);

    $this->get('/organisasi?fakultas='.$faculty->id)
        ->assertOk()
        ->assertSee('Dari Fakultas Itu')
        ->assertDontSee('Dari Fakultas Lain');
});

it('shows an empty state when no organisation matches the filter', function () {
    $this->withoutVite();

    Organization::factory()->create(['name' => 'HIMA Teknik', 'type' => OrganizationType::Hima]);

    $this->get('/organisasi?tipe=ukk')
        ->assertOk()
        ->assertSee('Tidak ada organisasi yang cocok')
        ->assertSee('0 organisasi ditemukan');
});
