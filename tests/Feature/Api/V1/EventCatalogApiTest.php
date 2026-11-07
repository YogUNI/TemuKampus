<?php

use App\Enums\EventFormat;
use App\Enums\OrganizationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Organization;
use App\Services\PosterProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Kontrak API v1 untuk aplikasi mobile.
 *
 * Katalog mobile WAJIB memakai aturan yang sama dengan web: hanya acara
 * `published` yang tidak disembunyikan dan masih berlangsung/akan datang,
 * plus objek poster bervarian 4:5.
 */
describe('GET /api/v1/events', function () {

    beforeEach(function () {
        Storage::fake('public');
        $this->org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
    });

    it('hanya mengembalikan acara terbit yang masih relevan', function () {
        Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'title' => 'Seminar Terbit',
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(3),
        ]);

        Event::factory()->draft()->create([
            'organization_id' => $this->org->id,
            'title' => 'Acara Draf',
        ]);

        Event::factory()->hidden()->create([
            'organization_id' => $this->org->id,
            'title' => 'Acara Disembunyikan',
        ]);

        Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'title' => 'Acara Sudah Lewat',
            'start_at' => now()->subDays(5),
            'end_at' => now()->subDays(5)->addHours(3),
        ]);

        $response = $this->getJson('/api/v1/events');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Seminar Terbit');
    });

    it('menyaring berdasarkan pencarian, kategori, format, dan gratis', function () {
        $category = Category::factory()->create(['name' => 'Seminar', 'slug' => 'seminar']);

        Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'title' => 'Workshop Cyber Security',
            'format' => EventFormat::Online->value,
            'is_paid' => true,
            'price' => 25000,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(3),
        ]);

        Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'category_id' => $category->id,
            'title' => 'Seminar Karier Digital',
            'format' => EventFormat::Offline->value,
            'is_paid' => false,
            'price' => 0,
            'start_at' => now()->addDays(4),
            'end_at' => now()->addDays(4)->addHours(3),
        ]);

        $this->getJson('/api/v1/events')->assertOk()->assertJsonCount(2, 'data');

        $this->getJson('/api/v1/events?search=Cyber')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Workshop Cyber Security');

        $this->getJson('/api/v1/events?category=seminar')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Seminar Karier Digital');

        $this->getJson('/api/v1/events?format=online')
            ->assertOk()
            ->assertJsonCount(1, 'data');

        $this->getJson('/api/v1/events?free_only=1')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.is_paid', false);
    });

    it('menyertakan objek poster dengan varian card & thumb untuk aplikasi', function () {
        $processor = app(PosterProcessor::class);

        $image = imagecreatetruecolor(1080, 1350);
        imagefilledrectangle($image, 0, 0, 1080, 1350, (int) imagecolorallocate($image, 36, 71, 245));
        $temp = tempnam(sys_get_temp_dir(), 'api_poster_').'.jpg';
        imagejpeg($image, $temp, 90);
        imagedestroy($image);

        $posterPath = $processor->process(
            new UploadedFile($temp, 'poster.jpg', 'image/jpeg', null, true)
        );

        Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'title' => 'Acara Dengan Poster',
            'poster_path' => $posterPath,
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(3),
        ]);

        $response = $this->getJson('/api/v1/events')->assertOk();

        $poster = $response->json('data.0.poster');

        expect($poster['original'])->toContain('.webp')
            ->and($poster['card'])->toContain('_600.webp')
            ->and($poster['thumb'])->toContain('_240.webp')
            ->and($poster['hero'])->toContain('_1200.webp');
    });

    it('menolak parameter filter yang tidak dikenal', function () {
        $this->getJson('/api/v1/events?format=holo')->assertStatus(422);
    });

    it('mengirim metadata paginasi yang dipakai aplikasi', function () {
        Event::factory()->published()->count(3)->create([
            'organization_id' => $this->org->id,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(3),
        ]);

        $this->getJson('/api/v1/events?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 3);
    });
});

describe('GET /api/v1/events/{slug}', function () {

    beforeEach(function () {
        Storage::fake('public');
        $this->org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
    });

    it('mengembalikan detail acara beserta penyelenggara', function () {
        $event = Event::factory()->published()->create([
            'organization_id' => $this->org->id,
            'title' => 'Seminar Detail',
            'slug' => 'seminar-detail',
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(3),
            'quota' => 10,
        ]);

        $this->getJson('/api/v1/events/'.$event->slug)
            ->assertOk()
            ->assertJsonPath('data.slug', 'seminar-detail')
            ->assertJsonPath('data.organization.id', $this->org->id)
            ->assertJsonPath('data.quota', 10)
            ->assertJsonPath('data.remaining_quota', 10)
            ->assertJsonPath('data.is_full', false);
    });

    it('404 untuk acara draf, tersembunyi, atau tidak ada', function () {
        $draft = Event::factory()->draft()->create(['organization_id' => $this->org->id]);
        $hidden = Event::factory()->hidden()->create(['organization_id' => $this->org->id]);

        $this->getJson('/api/v1/events/'.$draft->slug)->assertNotFound();
        $this->getJson('/api/v1/events/'.$hidden->slug)->assertNotFound();
        $this->getJson('/api/v1/events/acara-tidak-ada')->assertNotFound();
    });
});

describe('GET /api/v1/categories', function () {
    it('mengembalikan kategori terurut beserta jumlah acara terlihat', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $category = Category::factory()->create(['name' => 'Workshop', 'slug' => 'workshop', 'sort_order' => 1]);

        Event::factory()->published()->create([
            'organization_id' => $org->id,
            'category_id' => $category->id,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(3),
        ]);

        Event::factory()->draft()->create([
            'organization_id' => $org->id,
            'category_id' => $category->id,
        ]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'workshop')
            ->assertJsonPath('data.0.events_count', 1);
    });
});
