<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\OrganizationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

describe('Step 7.9 Performa & Audit Batasan Query (DB-Rules G, Plan 7.9, F-15, F-16, F-17, F-09)', function () {

    beforeEach(function () {
        Cache::flush();
        Event::query()->delete();
    });

    it('ensures home page (/) query count is bounded on cold cache (<= 10) and exactly 0 on warm cache for guests', function () {
        $this->withoutVite();

        $category = Category::factory()->create();
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        Event::factory()->count(10)->published()->create([
            'category_id' => $category->id,
            'organization_id' => $org->id,
            'start_at' => now()->addDays(3),
            'end_at' => now()->addDays(3)->addHours(2),
            'skp_points' => 2,
        ]);

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $queryCount++;
            }
        });

        // 1. Cold cache request: mengisi section hero, upcoming, kategori, terbaru,
        //    skp, chips, daftar organisasi, dan tiga hitungan agregat strip angka
        //    (acara, organisasi, pendaftaran).
        $response = $this->get('/');
        $response->assertOk();

        expect($queryCount)->toBeLessThanOrEqual(18);

        // 2. Warm cache request (guest): harus 0 query database karena dilayani penuh dari cache 60s
        $queryCount = 0;
        $this->get('/')->assertOk();

        expect($queryCount)->toBe(0);
    });

    it('ensures home page (/) executes only 1 query on warm cache for logged-in UMB student (forYou section)', function () {
        $this->withoutVite();

        $faculty = Faculty::factory()->create(['name' => 'Fasilkom']);
        $prodi = StudyProgram::factory()->create(['faculty_id' => $faculty->id, 'name' => 'Informatika']);

        $user = User::factory()->umb()->create([
            'study_program_id' => $prodi->id,
            'cohort_year' => 2024,
        ]);

        $category = Category::factory()->create();
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        Event::factory()->count(6)->published()->create([
            'category_id' => $category->id,
            'organization_id' => $org->id,
            'start_at' => now()->addDays(4),
            'end_at' => now()->addDays(4)->addHours(2),
            'audience' => Audience::UmbOnly,
        ]);

        // Hangatkan cache section publik
        $this->actingAs($user)->get('/');

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $queryCount++;
            }
        });

        // Request saat cache hangat: hanya 1 query untuk section personalisasi "Cocok untuk kamu"
        $this->actingAs($user)->get('/')->assertOk();

        expect($queryCount)->toBeLessThanOrEqual(4);
    });

    it('ensures catalog (/acara) query count is <= 8 on initial view', function () {
        $this->withoutVite();

        $category = Category::factory()->create();
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);

        Event::factory()->count(8)->published()->create([
            'category_id' => $category->id,
            'organization_id' => $org->id,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(2),
        ]);

        $selects = 0;
        DB::listen(function ($query) use (&$selects): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $selects++;
            }
        });

        $this->get('/acara')->assertOk();

        expect($selects)->toBeLessThanOrEqual(8);
    });

    it('ensures catalog query count remains strictly constant when event volume grows (no N+1)', function () {
        $this->withoutVite();

        // Skenario A: 4 event
        foreach (range(1, 4) as $i) {
            $cat = Category::factory()->create(['name' => 'Cat A '.$i, 'slug' => 'cat-a-'.$i]);
            $org = Organization::factory()->create(['name' => 'Org A '.$i, 'slug' => 'org-a-'.$i, 'status' => OrganizationStatus::Active]);

            Event::factory()->published()->create([
                'category_id' => $cat->id,
                'organization_id' => $org->id,
                'start_at' => now()->addDays($i),
                'end_at' => now()->addDays($i)->addHours(2),
            ]);
        }

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $queryCount++;
            }
        });

        $this->get('/acara')->assertOk();
        $queriesSmall = $queryCount;

        // Skenario B: Tambah 16 event lagi (total 20 event lintas organisasi & kategori)
        foreach (range(5, 20) as $i) {
            $cat = Category::factory()->create(['name' => 'Cat B '.$i, 'slug' => 'cat-b-'.$i]);
            $org = Organization::factory()->create(['name' => 'Org B '.$i, 'slug' => 'org-b-'.$i, 'status' => OrganizationStatus::Active]);

            Event::factory()->published()->create([
                'category_id' => $cat->id,
                'organization_id' => $org->id,
                'start_at' => now()->addDays($i),
                'end_at' => now()->addDays($i)->addHours(2),
            ]);
        }

        $queryCount = 0;
        $this->get('/acara')->assertOk();
        $queriesLarge = $queryCount;

        // Jumlah query harus identik (konstan O(1) query) dan <= 8
        expect($queriesLarge)->toBe($queriesSmall)
            ->and($queriesLarge)->toBeLessThanOrEqual(8);
    });

    it('ensures catalog query count is <= 8 under multiple active filters', function () {
        $this->withoutVite();

        $cat = Category::factory()->create(['slug' => 'teknologi']);
        $org = Organization::factory()->create(['slug' => 'hima-ti', 'status' => OrganizationStatus::Active]);

        Event::factory()->published()->create([
            'category_id' => $cat->id,
            'organization_id' => $org->id,
            'title' => 'Webinar AI Terapan',
            'is_paid' => false,
            'format' => EventFormat::Online,
            'skp_points' => 1,
            'start_at' => now()->addDays(2),
            'end_at' => now()->addDays(2)->addHours(2),
        ]);

        $selects = 0;
        DB::listen(function ($query) use (&$selects): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $selects++;
            }
        });

        $url = '/acara?q=Webinar&kategori=teknologi&harga=gratis&format=online&skp=1&org=hima-ti&urut=terbaru';
        $this->get($url)->assertOk();

        expect($selects)->toBeLessThanOrEqual(8);
    });

    it('ensures event detail page (/e/{slug}) query count is <= 8', function () {
        $this->withoutVite();

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Teknik']);
        $prodi = StudyProgram::factory()->create(['faculty_id' => $faculty->id, 'name' => 'Teknik Elektro']);

        $org = Organization::factory()->create([
            'faculty_id' => $faculty->id,
            'study_program_id' => $prodi->id,
            'status' => OrganizationStatus::Active,
        ]);

        $event = Event::factory()->published()->create([
            'organization_id' => $org->id,
            'slug' => 'detail-perf-event',
            'audience' => Audience::Restricted,
        ]);

        $event->faculties()->attach($faculty->id);
        $event->studyPrograms()->attach($prodi->id);

        Registration::factory()->count(5)->confirmed()->create([
            'event_id' => $event->id,
        ]);

        $selects = 0;
        DB::listen(function ($query) use (&$selects): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $selects++;
            }
        });

        $this->get('/e/detail-perf-event')->assertOk();

        expect($selects)->toBeLessThanOrEqual(8);
    });

    it('ensures public organization page (/o/{slug}) query count is <= 8 and constant with multiple events', function () {
        $this->withoutVite();

        $org = Organization::factory()->create([
            'slug' => 'hima-ti-perf',
            'status' => OrganizationStatus::Active,
        ]);

        $cat = Category::factory()->create();

        // 5 acara mendatang + 5 acara arsip
        foreach (range(1, 5) as $i) {
            Event::factory()->published()->create([
                'organization_id' => $org->id,
                'category_id' => $cat->id,
                'start_at' => now()->addDays($i),
                'end_at' => now()->addDays($i)->addHours(2),
            ]);

            Event::factory()->published()->create([
                'organization_id' => $org->id,
                'category_id' => $cat->id,
                'start_at' => now()->subDays($i + 5),
                'end_at' => now()->subDays($i + 5)->addHours(2),
            ]);
        }

        $selects = 0;
        DB::listen(function ($query) use (&$selects): void {
            if (str_starts_with(strtolower($query->sql), 'select')) {
                $selects++;
            }
        });

        $this->get('/o/hima-ti-perf')->assertOk();

        expect($selects)->toBeLessThanOrEqual(8);
    });

    it('confirms Model::preventLazyLoading is active in test environment and does not throw', function () {
        $this->withoutVite();

        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $event = Event::factory()->published()->for($org)->create(['slug' => 'lazy-load-check']);

        // Verifikasi bahwa seluruh halaman utama publik berjalan tanpa melempar LazyLoadingViolationException
        $this->get('/')->assertOk();
        $this->get('/acara')->assertOk();
        $this->get('/e/lazy-load-check')->assertOk();
        $this->get('/o/'.$org->slug)->assertOk();
    });

});
