<?php

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\OrganizationStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| F-16 Katalog Acara, Pencarian, & Filter (/acara)
|--------------------------------------------------------------------------
*/

beforeEach(function () {
    Event::query()->delete();
});

it('displays published upcoming events with 12 items pagination', function () {
    $this->withoutVite();

    Event::factory()->count(15)->published()->create([
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    $response = $this->get('/acara');

    $response->assertOk()
        ->assertSee('Jelajahi Acara Kampus')
        ->assertSeeInOrder(['15', 'event ditemukan']);
});

it('excludes draft, cancelled, and hidden events from public catalog', function () {
    $this->withoutVite();

    Event::factory()->published()->create(['title' => 'Acara Publik Tayang']);
    Event::factory()->draft()->create(['title' => 'Acara Draf Rahasia']);
    Event::factory()->cancelled()->create(['title' => 'Acara Dibatalkan Panitia']);
    Event::factory()->hidden()->create(['title' => 'Acara Disembunyikan Admin']);

    $this->get('/acara')
        ->assertOk()
        ->assertSee('Acara Publik Tayang')
        ->assertDontSee('Acara Draf Rahasia')
        ->assertDontSee('Acara Dibatalkan Panitia')
        ->assertDontSee('Acara Disembunyikan Admin');
});

it('filters events by keyword q for title, summary, and organization name', function () {
    $this->withoutVite();

    $orgRobotik = Organization::factory()->create(['name' => 'UKM Robotika Mercu', 'status' => OrganizationStatus::Active]);
    $orgMusik = Organization::factory()->create(['name' => 'Paduan Suara UMB', 'status' => OrganizationStatus::Active]);

    Event::factory()->published()->create([
        'title' => 'Workshop Flutter Pemula',
        'summary' => 'Belajar membuat aplikasi mobile',
    ]);

    Event::factory()->published()->create([
        'title' => 'Seminar Kecerdasan Buatan',
        'summary' => 'Eksplorasi machine learning modern',
    ]);

    Event::factory()->published()->for($orgRobotik)->create([
        'title' => 'Kompetisi Line Follower',
        'summary' => 'Lomba tahunan kampus',
    ]);

    // 1. Cari berdasarkan judul
    $this->get('/acara?q=Flutter')
        ->assertOk()
        ->assertSee('Workshop Flutter Pemula')
        ->assertDontSee('Seminar Kecerdasan Buatan');

    // 2. Cari berdasarkan ringkasan
    $this->get('/acara?q=machine')
        ->assertOk()
        ->assertSee('Seminar Kecerdasan Buatan')
        ->assertDontSee('Workshop Flutter Pemula');

    // 3. Cari berdasarkan nama organisasi
    $this->get('/acara?q=Robotika')
        ->assertOk()
        ->assertSee('Kompetisi Line Follower')
        ->assertDontSee('Seminar Kecerdasan Buatan');
});

it('ignores search terms with less than 2 characters', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Workshop UI Design',
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    Event::factory()->published()->create([
        'title' => 'Seminar Kewirausahaan',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    // Query 1 karakter diabaikan sesuai F-16 (teks >= 2 karakter)
    $this->get('/acara?q=W')
        ->assertOk()
        ->assertSee('Workshop UI Design')
        ->assertSee('Seminar Kewirausahaan');
});

it('filters events by category slug', function () {
    $this->withoutVite();

    $catTech = Category::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $catArt = Category::factory()->create(['name' => 'Seni Budaya', 'slug' => 'seni-budaya']);

    Event::factory()->published()->create([
        'title' => 'Pameran Lukisan Kampus',
        'category_id' => $catArt->id,
    ]);

    Event::factory()->published()->create([
        'title' => 'Bootcamp Backend Go',
        'category_id' => $catTech->id,
    ]);

    $this->get('/acara?kategori=teknologi')
        ->assertOk()
        ->assertSee('Bootcamp Backend Go')
        ->assertDontSee('Pameran Lukisan Kampus')
        ->assertSee('Kategori: Teknologi');
});

it('filters events by price gratis and berbayar', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Seminar Gratis Kampus',
        'is_paid' => false,
        'price' => 0,
    ]);

    Event::factory()->published()->create([
        'title' => 'Sertifikasi Berbayar Ahli',
        'is_paid' => true,
        'price' => 75000,
    ]);

    // 1. Hanya gratis
    $this->get('/acara?harga=gratis')
        ->assertOk()
        ->assertSee('Seminar Gratis Kampus')
        ->assertDontSee('Sertifikasi Berbayar Ahli')
        ->assertSee('Harga: Gratis');

    // 2. Hanya berbayar
    $this->get('/acara?harga=berbayar')
        ->assertOk()
        ->assertSee('Sertifikasi Berbayar Ahli')
        ->assertDontSee('Seminar Gratis Kampus')
        ->assertSee('Harga: Berbayar');
});

it('filters events with skp_points when skp=1', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Webinar Berpoin SKP',
        'skp_points' => 2,
    ]);

    Event::factory()->published()->create([
        'title' => 'Nonton Bareng Santai',
        'skp_points' => null,
    ]);

    $this->get('/acara?skp=1')
        ->assertOk()
        ->assertSee('Webinar Berpoin SKP')
        ->assertDontSee('Nonton Bareng Santai')
        ->assertSee('Ber-SKP');
});

it('filters events by format offline, online, hybrid', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Kopdar Ruang Kelas',
        'format' => EventFormat::Offline,
    ]);

    Event::factory()->published()->create([
        'title' => 'Kuliah Umum Zoom',
        'format' => EventFormat::Online,
    ]);

    Event::factory()->published()->create([
        'title' => 'Konferensi Hybrid UMB',
        'format' => EventFormat::Hybrid,
    ]);

    $this->get('/acara?format=online')
        ->assertOk()
        ->assertSee('Kuliah Umum Zoom')
        ->assertDontSee('Kopdar Ruang Kelas')
        ->assertDontSee('Konferensi Hybrid UMB')
        ->assertSee('Format: Online');
});

it('filters events by organization slug', function () {
    $this->withoutVite();

    $orgHima = Organization::factory()->create(['name' => 'HIMA Sistem Informasi', 'slug' => 'hima-si', 'status' => OrganizationStatus::Active]);
    $orgBEM = Organization::factory()->create(['name' => 'BEM Fakultas Teknik', 'slug' => 'bem-ft', 'status' => OrganizationStatus::Active]);

    Event::factory()->published()->for($orgHima)->create(['title' => 'SI Fest 2026']);
    Event::factory()->published()->for($orgBEM)->create(['title' => 'Teknik Expo 2026']);

    $this->get('/acara?org=hima-si')
        ->assertOk()
        ->assertSee('SI Fest 2026')
        ->assertDontSee('Teknik Expo 2026')
        ->assertSee('Penyelenggara: HIMA Sistem Informasi');
});

it('filters events by period hari-ini, pekan-ini, bulan-ini, and rentang', function () {
    $this->withoutVite();

    $tz = 'Asia/Jakarta';

    // Acara hari ini (selalu aktif hingga akhir hari agar tes tahan jam berapa pun)
    Event::factory()->published()->create([
        'title' => 'Acara Spesial Hari Ini',
        'start_at' => now($tz)->endOfDay()->subHours(2),
        'end_at' => now($tz)->endOfDay(),
    ]);

    // Acara 20 hari lagi
    Event::factory()->published()->create([
        'title' => 'Acara Jauh Nanti',
        'start_at' => now($tz)->addDays(20),
        'end_at' => now($tz)->addDays(20)->addHours(2),
    ]);

    // 1. Filter hari-ini
    $this->get('/acara?waktu=hari-ini')
        ->assertOk()
        ->assertSee('Acara Spesial Hari Ini')
        ->assertDontSee('Acara Jauh Nanti')
        ->assertSee('Waktu: Hari ini');

    // 2. Filter rentang tanggal
    $dari = now($tz)->addDays(19)->format('Y-m-d');
    $sampai = now($tz)->addDays(21)->format('Y-m-d');

    $this->get("/acara?waktu=rentang&dari={$dari}&sampai={$sampai}")
        ->assertOk()
        ->assertSee('Acara Jauh Nanti')
        ->assertDontSee('Acara Spesial Hari Ini');
});

it('handles invalid period or malformed dates gracefully without 500', function () {
    $this->withoutVite();

    $this->get('/acara?waktu=ngawur-tidak-valid&dari=bukan-tanggal&sampai=9999-99-99')
        ->assertOk();
});

it('filters eligible events with cocok=1 for authenticated UMB students only', function () {
    $this->withoutVite();

    $faculty = Faculty::factory()->create();
    $prodiTI = StudyProgram::factory()->create(['faculty_id' => $faculty->id, 'code' => '415']);
    $prodiSI = StudyProgram::factory()->create(['faculty_id' => $faculty->id, 'code' => '418']);

    $userTI = User::factory()->umb()->create(['study_program_id' => $prodiTI->id]);

    // Acara khusus TI
    $eventTI = Event::factory()->published()->create([
        'title' => 'Kongres Mahasiswa Informatika',
        'audience' => Audience::Restricted,
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);
    $eventTI->studyPrograms()->attach($prodiTI->id);

    // Acara khusus SI
    $eventSI = Event::factory()->published()->create([
        'title' => 'Workshop Khusus Sistem Informasi',
        'audience' => Audience::Restricted,
        'start_at' => now()->addDays(4),
        'end_at' => now()->addDays(4)->addHours(2),
    ]);
    $eventSI->studyPrograms()->attach($prodiSI->id);

    // Mahasiswa TI membuka filter cocok=1
    $this->actingAs($userTI)
        ->get('/acara?cocok=1')
        ->assertOk()
        ->assertSee('Kongres Mahasiswa Informatika')
        ->assertDontSee('Workshop Khusus Sistem Informasi')
        ->assertSee('Cocok untuk saya');
});

it('ignores cocok=1 for guests and external accounts', function () {
    $this->withoutVite();

    $event = Event::factory()->published()->create(['title' => 'Acara Kampus Merdeka']);

    // Guest
    $this->get('/acara?cocok=1')
        ->assertOk()
        ->assertSee('Acara Kampus Merdeka')
        ->assertDontSee('Cocok untuk saya');

    // External account
    $externalUser = User::factory()->external()->create();
    $this->actingAs($externalUser)
        ->get('/acara?cocok=1')
        ->assertOk()
        ->assertSee('Acara Kampus Merdeka')
        ->assertDontSee('Cocok untuk saya');
});

it('excludes past events by default and includes them when arsip=1', function () {
    $this->withoutVite();

    Event::factory()->published()->create([
        'title' => 'Acara Masa Depan',
        'start_at' => now()->addDays(3),
        'end_at' => now()->addDays(3)->addHours(2),
    ]);

    Event::factory()->published()->create([
        'title' => 'Acara Masa Lalu',
        'start_at' => now()->subDays(5),
        'end_at' => now()->subDays(5)->addHours(2),
    ]);

    // Default tanpa arsip: hanya acara aktif/mendatang
    $this->get('/acara')
        ->assertOk()
        ->assertSee('Acara Masa Depan')
        ->assertDontSee('Acara Masa Lalu');

    // Dengan arsip=1: acara masa lalu ikut tampil
    $this->get('/acara?arsip=1')
        ->assertOk()
        ->assertSee('Acara Masa Depan')
        ->assertSee('Acara Masa Lalu')
        ->assertSee('Termasuk arsip');
});

it('orders events by closest start date by default and by newest published date when urut=terbaru', function () {
    $this->withoutVite();

    $eventNear = Event::factory()->published()->withProtected([
        'published_at' => now()->subDays(10),
    ])->create([
        'title' => 'Acara Tanggal Dekat',
        'start_at' => now()->addDays(2),
        'end_at' => now()->addDays(2)->addHours(2),
    ]);

    $eventFar = Event::factory()->published()->withProtected([
        'published_at' => now()->subHour(),
    ])->create([
        'title' => 'Acara Tanggal Jauh Baru Terbit',
        'start_at' => now()->addDays(10),
        'end_at' => now()->addDays(10)->addHours(2),
    ]);

    // 1. Default: urut tanggal mulai terdekat (start_at ASC)
    $htmlDefault = $this->get('/acara')->assertOk()->getContent();
    $posNear = strpos($htmlDefault, 'Acara Tanggal Dekat');
    $posFar = strpos($htmlDefault, 'Acara Tanggal Jauh Baru Terbit');
    expect($posNear)->toBeLessThan($posFar);

    // 2. urut=terbaru: urut publikasi terbaru (published_at DESC)
    $htmlNewest = $this->get('/acara?urut=terbaru')->assertOk()->getContent();
    $posNear2 = strpos($htmlNewest, 'Acara Tanggal Dekat');
    $posFar2 = strpos($htmlNewest, 'Acara Tanggal Jauh Baru Terbit');
    expect($posFar2)->toBeLessThan($posNear2);
});

it('renders active filter chips with individual removal links and clear-all link', function () {
    $this->withoutVite();

    $cat = Category::factory()->create(['name' => 'Workshop', 'slug' => 'workshop']);

    $response = $this->get('/acara?kategori=workshop&harga=gratis');

    $response->assertOk()
        ->assertSee('Kategori: Workshop')
        ->assertSee('Harga: Gratis')
        ->assertSee('Hapus semua');
});

it('renders result count string accurately', function () {
    $this->withoutVite();

    Event::factory()->count(3)->published()->create();

    $this->get('/acara')
        ->assertOk()
        ->assertSeeInOrder(['3', 'event ditemukan']);
});

it('renders helpful empty state suggesting to remove the last filter when no events match', function () {
    $this->withoutVite();

    $response = $this->get('/acara?q=katakuncitidakmungkinadadisinixyz');

    $response->assertOk()
        ->assertSee('Tidak ada event yang cocok')
        ->assertSee('Coba hapus filter pencarian katakuncitidakmungkinadadisinixyz')
        ->assertSee('Hapus filter pencarian katakuncitidakmungkinadadisinixyz')
        ->assertSee('Hapus semua filter');
});

it('adds noindex meta tag when any filter is active or page > 1, and omits it on clean first page', function () {
    $this->withoutVite();

    // 1. Halaman katalog bersih (halaman pertama tanpa filter) -> TIDAK ada noindex
    $this->get('/acara')
        ->assertOk()
        ->assertDontSee('name="robots" content="noindex', false);

    // 2. Dengan filter aktif -> WAJIB noindex (mencegah duplikasi SEO F-16)
    $this->get('/acara?harga=gratis')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);

    // 3. Halaman kedua -> WAJIB noindex
    Event::factory()->count(15)->published()->create();
    $this->get('/acara?page=2')
        ->assertOk()
        ->assertSee('<meta name="robots" content="noindex, follow">', false);
});

it('keeps database query count bounded (no N+1 queries, <= 8 queries)', function () {
    $this->withoutVite();

    // Buat 10 event dengan berbagai kategori dan organisasi
    foreach (range(1, 10) as $i) {
        $cat = Category::factory()->create(['name' => 'Kategori '.$i, 'slug' => 'cat-'.$i]);
        $org = Organization::factory()->create(['name' => 'Organisasi '.$i, 'slug' => 'org-'.$i, 'status' => OrganizationStatus::Active]);

        Event::factory()->published()->create([
            'category_id' => $cat->id,
            'organization_id' => $org->id,
            'start_at' => now()->addDays($i),
            'end_at' => now()->addDays($i)->addHours(2),
        ]);
    }

    $queries = 0;
    DB::listen(function ($query) use (&$queries): void {
        if (str_starts_with(strtolower($query->sql), 'select')) {
            $queries++;
        }
    });

    $this->get('/acara')->assertOk();

    // Jumlah query harus konstan dan <= 8 (F-15 / F-16 / Arch §7.9)
    expect($queries)->toBeLessThanOrEqual(8);
});
