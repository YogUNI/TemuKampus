<?php

use App\Enums\EventFormat;
use App\Livewire\CatalogFilters;
use App\Models\Category;
use App\Models\Event;
use Livewire\Livewire;

describe('Step 7.8 Livewire CatalogFilters (F-16, Plan 7.8)', function () {

    beforeEach(function () {
        Event::query()->delete();
    });

    it('renders reactive catalog filters component with events', function () {
        Event::factory()->count(3)->published()->create([
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(3),
        ]);

        Livewire::test(CatalogFilters::class)
            ->assertOk()
            ->assertSee('event ditemukan')
            ->assertSeeHtml('name="q"');
    });

    it('reactively filters events by search query q', function () {
        Event::factory()->published()->create([
            'title' => 'Workshop Flutter Mobile',
            'summary' => 'Belajar aplikasi multiplatform',
        ]);

        Event::factory()->published()->create([
            'title' => 'Seminar Cloud Computing',
            'summary' => 'Membangun infrastruktur modern',
        ]);

        Livewire::test(CatalogFilters::class)
            ->assertSee('Workshop Flutter Mobile')
            ->assertSee('Seminar Cloud Computing')
            ->set('q', 'Flutter')
            ->assertSee('Workshop Flutter Mobile')
            ->assertDontSee('Seminar Cloud Computing');
    });

    it('reactively filters events by category slug', function () {
        $catTech = Category::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi']);
        $catArt = Category::factory()->create(['name' => 'Seni', 'slug' => 'seni']);

        Event::factory()->published()->create([
            'category_id' => $catTech->id,
            'title' => 'Hackathon Web 2026',
        ]);

        Event::factory()->published()->create([
            'category_id' => $catArt->id,
            'title' => 'Pameran Fotografi Kampus',
        ]);

        Livewire::test(CatalogFilters::class)
            ->set('kategori', 'teknologi')
            ->assertSee('Hackathon Web 2026')
            ->assertDontSee('Pameran Fotografi Kampus')
            ->set('kategori', 'seni')
            ->assertSee('Pameran Fotografi Kampus')
            ->assertDontSee('Hackathon Web 2026');
    });

    it('reactively filters events by price (gratis vs berbayar)', function () {
        Event::factory()->published()->create([
            'title' => 'Seminar Karir Gratis',
            'is_paid' => false,
            'price' => 0,
        ]);

        Event::factory()->published()->create([
            'title' => 'Bootcamp Coding Berbayar',
            'is_paid' => true,
            'price' => 50000,
        ]);

        Livewire::test(CatalogFilters::class)
            ->set('harga', 'gratis')
            ->assertSee('Seminar Karir Gratis')
            ->assertDontSee('Bootcamp Coding Berbayar')
            ->set('harga', 'berbayar')
            ->assertSee('Bootcamp Coding Berbayar')
            ->assertDontSee('Seminar Karir Gratis');
    });

    it('reactively filters events by format (offline, online, hybrid)', function () {
        Event::factory()->published()->create([
            'title' => 'Workshop Tatap Muka',
            'format' => EventFormat::Offline,
        ]);

        Event::factory()->published()->create([
            'title' => 'Webinar Daring Nasional',
            'format' => EventFormat::Online,
        ]);

        Livewire::test(CatalogFilters::class)
            ->set('format', 'offline')
            ->assertSee('Workshop Tatap Muka')
            ->assertDontSee('Webinar Daring Nasional')
            ->set('format', 'online')
            ->assertSee('Webinar Daring Nasional')
            ->assertDontSee('Workshop Tatap Muka');
    });

    it('reactively filters events with skp points', function () {
        Event::factory()->published()->create([
            'title' => 'Kuliah Umum Bersertifikat SKP',
            'skp_points' => 2,
        ]);

        Event::factory()->published()->create([
            'title' => 'Kumpul Komunitas Santai',
            'skp_points' => null,
        ]);

        Livewire::test(CatalogFilters::class)
            ->set('skp', '1')
            ->assertSee('Kuliah Umum Bersertifikat SKP')
            ->assertDontSee('Kumpul Komunitas Santai');
    });

    it('allows clearing a single filter or all filters', function () {
        $cat = Category::factory()->create(['name' => 'Akademik', 'slug' => 'akademik']);

        Event::factory()->published()->create([
            'category_id' => $cat->id,
            'title' => 'Seminar Riset Informatika',
        ]);

        Livewire::test(CatalogFilters::class)
            ->set('q', 'Riset')
            ->set('kategori', 'akademik')
            ->assertSee('Seminar Riset Informatika')
            ->call('clearFilter', 'q')
            ->assertSet('q', '')
            ->assertSet('kategori', 'akademik')
            ->call('clearAllFilters')
            ->assertSet('q', '')
            ->assertSet('kategori', '')
            ->assertSet('urut', 'terdekat');
    });

    it('resets pagination when filter properties change', function () {
        Event::factory()->count(15)->published()->create();

        Livewire::test(CatalogFilters::class)
            ->call('setPage', 2)
            ->assertSet('paginators.page', 2)
            ->set('q', 'Laravel')
            ->assertSet('paginators.page', 1);
    });

});
