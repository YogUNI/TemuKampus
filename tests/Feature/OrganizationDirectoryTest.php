<?php

use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Models\Event;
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
